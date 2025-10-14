from frappe import _
import frappe
import json
from frappe.model.document import Document
from moota.moota.moota_connector import MootaConnector
from frappe.utils import formatdate, getdate, today, add_days

@frappe.whitelist()
def add_bank_accounts(accounts, company):
	try:
		accounts = json.loads(accounts)
	except TypeError:
		pass
	result = []

	parent_gl_account = frappe.db.get_all(
		"Account", {"company": company, "account_type": "Bank", "is_group": 1, "disabled": 0}
	)
	if not parent_gl_account:
		frappe.throw(
			_(
				"Please setup and enable a group account with the Account Type - {0} for the company {1}"
			).format(frappe.bold(_("Bank")), company)
		)

	for account in accounts:
		acc_type = frappe.db.get_value("Bank Account Type", account["bank_type"])
		if not acc_type:
			add_account_type(account["bank_type"])
		bank = add_institution(account["label"])
		# acc_subtype = frappe.db.get_value("Bank Account Subtype", account["subtype"])
		# if not acc_subtype:
		# 	add_account_subtype(account["subtype"])

		bank_account_name = "{} - {}".format(account["atas_nama"], bank)
		existing_bank_account = frappe.db.exists("Bank Account", bank_account_name)
		if not existing_bank_account:
			try:
				gl_account = frappe.get_doc(
					{
						"doctype": "Account",
						"account_name": bank_account_name,
						"parent_account": parent_gl_account[0].name,
						"account_type": "Bank",
						"company": company,
					}
				)
				gl_account.insert(ignore_if_duplicate=True)

				new_account = frappe.get_doc(
					{
						"doctype": "Bank Account",
						"bank": bank,
						"account": gl_account.name,
						"account_name": account["atas_nama"],
						"account_type": account.get("bank_type", ""),
						# "deposit": account["amount"],

						# "account_subtype": account.get("subtype", ""),
						# "mask": account.get("mask", ""),
						"moota_bank_id": account["bank_id"],
						"is_company_account": 1,
						"company": company,
						"bank_account_no": account["account_number"]
					}
				)
				new_account.insert()

				result.append(new_account.name)
			except frappe.UniqueValidationError:
				frappe.msgprint(
					_("Bank account {0} already exists and could not be created again").format(
						account["name"]
					)
				)
			except Exception:
				frappe.log_error("Moota Link Error")
				frappe.throw(
					_("There was an error creating Bank Account while linking with Moota."),
					title=_("Moota Link Failed"),
				)

		else:
			try:
				existing_account = frappe.get_doc("Bank Account", existing_bank_account)
				existing_account.update(
					{
						"bank": bank["bank_name"],
						"account_name": account["name"],
						"account_type": account.get("type", ""),
						# "mask": account.get("mask", ""),
						"moota_bank_id": account["bank_id"],
					}
				)
				existing_account.save()
				result.append(existing_bank_account)
			except Exception:
				frappe.log_error("Moota Link Error")
				frappe.throw(
					_("There was an error updating Bank Account {} while linking with Moota.").format(
						existing_bank_account
					),
					title=_("Moota Link Failed"),
				)

	return result


def add_account_type(account_type):
	try:
		frappe.get_doc({"doctype": "Bank Account Type", "account_type": account_type}).insert()
	except Exception:
		frappe.throw(frappe.get_traceback())


def add_account_subtype(account_subtype):
	try:
		frappe.get_doc({"doctype": "Bank Account Subtype", "account_subtype": account_subtype}).insert()
	except Exception:
		frappe.throw(frappe.get_traceback())

def add_institution(name):

	bank = None

	if not frappe.db.exists("Bank", name):
		try:
			bank = frappe.get_doc(
				{
					"doctype": "Bank",
					"bank_name": name,
					# "Moota_access_token": access_token,
				}
			)
			bank.insert()
		except Exception:
			frappe.log_error("Moota Link Error")
	else:
		bank = frappe.get_doc("Bank", name)
		# bank.Moota_access_token = access_token
		# bank.save()

	return bank.get("bank_name")



def sync_transactions(bank_account, bank_id):
	"""Sync transactions based on the last integration date as the start date, after sync is completed
	add the transaction date of the oldest transaction as the last integration date."""
	last_transaction_date = frappe.db.get_value("Bank Account", bank_account, "moota_last_integration")
	if last_transaction_date:
		start_date = formatdate(last_transaction_date, "YYYY-MM-dd")
	else:
		start_date = formatdate(add_days(today(), -7), "YYYY-MM-dd")
	end_date = formatdate(today(), "YYYY-MM-dd")

	try:
		transactions = get_transactions(
			bank_id=bank_id, start_date=start_date, end_date=end_date
		)
		result = []
		if transactions:
			for transaction in reversed(transactions):
				result += new_bank_transaction(transaction, bank_account=bank_account)

		if result:
			last_transaction_date = frappe.db.get_value("Bank Transaction", result.pop(), "date")

			frappe.logger().info(
				f"Moota added {len(result)} new Bank Transactions from '{bank_account}' between {start_date} and {end_date}"
			)

			frappe.db.set_value("Bank Account", bank_account, "moota_last_integration", last_transaction_date)
	except Exception:
		frappe.log_error(frappe.get_traceback(), _("Moota transactions sync error"))


def get_transactions( bank_id=None, start_date=None, end_date=None):
	plaid = MootaConnector()

	# transactions = []
	# try:
	transactions = plaid.get_transactions(start_date=start_date, end_date=end_date, bank_id=bank_id)
	# except ItemError as e:
	# 	if e.code == "ITEM_LOGIN_REQUIRED":
	# 		msg = _("There was an error syncing transactions.") + " "
	# 		msg += _("Please refresh or reset the Moota linking of the Bank {}.").format(bank) + " "
	# 		frappe.log_error(message=msg, title=_("Moota Link Refresh Required"))

	return transactions


def new_bank_transaction(transaction, bank_account):
	result = []

	bank_account = frappe.get_doc("Bank Account", bank_account)

	# tags = []
	# if transaction["category"]:
	# 	try:
	# 		tags += transaction["category"]
	# 		tags += [f'Moota Cat. {transaction["category_id"]}']
	# 	except KeyError:
	# 		pass

	if not frappe.db.exists(
		"Bank Transaction", dict(transaction_id=transaction["mutation_id"])
	):
		try:
			new_transaction = frappe.get_doc(
				{
					"doctype": "Bank Transaction",
					"date": getdate(transaction["date"]),
					"bank_account": bank_account,
					"deposit": transaction["amount"],
					# "withdrawal": transaction[""],
					# "currency": transaction["iso_currency_code"],	
					"transaction_id": transaction["mutation_id"],
					"transaction_type": (
						transaction["type"]
					),
					"description": transaction["description"],
				}
			)
			new_transaction.insert()
			new_transaction.submit()

			# for tag in tags:
			# 	add_tag(tag, "Bank Transaction", new_transaction.name)

			result.append(new_transaction.name)

		except Exception:
			print("errror")
			frappe.throw(_("Bank transaction creation error"))

	return result


def automatic_synchronization():
	settings = frappe.get_doc("Moota Settings", "Moota Settings")
	if settings.enabled == 1 and settings.automatic_sync == 1:
		enqueue_synchronization()


@frappe.whitelist()
def enqueue_synchronization():
	accounts = frappe.get_all(
		"Bank Account", filters={"moota_bank_id": ["!=", ""]}, fields=["name", "bank", "moota_bank_id"]
	)
	
	for account in accounts:
		# sync_transactions(bank_account=account.name, bank_id=account.moota_bank_id)
		frappe.enqueue(
			"moota.moota.doctype.moota_settings.moota_settings.sync_transactions",
			bank_account=account.name,
			bank_id=account.moota_bank_id,
		)