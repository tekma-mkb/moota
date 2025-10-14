# Copyright (c) 2025, MKB and contributors
# For license information, please see license.txt

from frappe import _
import frappe
import json
from frappe.model.document import Document
from moota.moota.moota_connector import MootaConnector
from frappe.utils import formatdate, get_datetime, today, add_days
from moota.moota.doctype.moota_bank_account.moota_bank_account import MOOTA_BANK_ACCOUNT
from moota.moota.doctype.moota_bank_transaction.moota_bank_transaction import MOOTA_BANK_TRANSACTION, MOOTA_TRANSACTION_TYPE
import moota
class MootaSettings(Document):

	@staticmethod
	@frappe.whitelist()
	def get_bank_accounts():
		moota = MootaConnector()
		return moota.bank_accounts()
	
@frappe.whitelist()
def add_bank_accounts(accounts):
	try:
		accounts = json.loads(accounts)
	except TypeError:
		pass
	result = []

	for account in accounts:
		existing_bank_account = frappe.db.exists(MOOTA_BANK_ACCOUNT, "{}-{}".format(account.get("label"), account.get("account_number")))
		if not existing_bank_account:
			new_account = frappe.get_doc({
				"doctype": MOOTA_BANK_ACCOUNT,
				"bank_id": account.get("bank_id"),
				"account_number": account.get("account_number"),
				"account_name": account.get("atas_nama"),
				"balance": safe_abs(account.get("balance")),
				"bank_type": account.get("bank_type"),
				"bank_icon": account.get("icon"),
				"bank": account.get("label"),
			})
			new_account.insert()
			result.append(new_account)
		else:
			existing_account = frappe.get_doc(MOOTA_BANK_ACCOUNT, existing_bank_account)
			existing_account.update({
				"balance": abs(account.get("balance")),
				"bank_id": account.get("bank_id")
			})
			existing_account.save()
			result.append(existing_account)
	return result
# @frappe.whitelist()
# def get_webhook_url

def sync_transactions(bank_account, bank_id):
	"""Sync transactions based on the last integration date as the start date, after sync is completed
	add the transaction date of the oldest transaction as the last integration date."""
	last_transaction_date = frappe.db.get_value(MOOTA_BANK_ACCOUNT, bank_account, "last_integration")
	if last_transaction_date:
		start_date = formatdate(last_transaction_date, "YYYY-MM-dd")
	else:
		start_date = formatdate(add_days(today(), -7), "YYYY-MM-dd")
	end_date = formatdate(today(), "YYYY-MM-dd")
	moota = MootaConnector()
	try:
		transactions = moota.get_transactions(
			bank_id=bank_id, start_date=start_date, end_date=end_date
		)
		result = []
		if transactions:
			for transaction in reversed(transactions):
				new_transaction = new_bank_transaction(transaction, bank_account=bank_account)
				result.append(new_transaction)
		if len(result):
			last_transaction_date = frappe.db.get_value(MOOTA_BANK_TRANSACTION, result.pop(), "trx_datetime")
			frappe.logger().info(
				f"Moota added {len(result)} new Bank Transactions from '{bank_account}' between {start_date} and {end_date}"
			)
			frappe.db.set_value(MOOTA_BANK_ACCOUNT, bank_account, "last_integration", last_transaction_date)
	except Exception:
		frappe.log_error(frappe.get_traceback(), _("Moota transactions sync error"))
		frappe.throw(_("Moota transactions sync error"), frappe.get_traceback(True))
def new_bank_transaction(transaction, bank_account):
	result = []

	bank_account = frappe.get_doc(MOOTA_BANK_ACCOUNT, bank_account)
	exist_transaction = frappe.db.exists(
		MOOTA_BANK_TRANSACTION, dict(mutation_id=transaction["mutation_id"])
	)
	if not exist_transaction:
		try:
			trx_id, name = moota.get_trx_id(transaction["description"])
			new_transaction = frappe.get_doc(
				{
					"doctype": MOOTA_BANK_TRANSACTION,
					"trx_datetime": get_datetime(transaction["created_at"]),
					"bank_account": bank_account,
					"amount": transaction["amount"],
					"balance": transaction["balance"],
					"mutation_id": transaction["mutation_id"],
					"type": MOOTA_TRANSACTION_TYPE[transaction["type"]],
					"description": transaction["description"],
					"modified": transaction["created_at"],
					"transaction_id": trx_id,
					# "transaction_name": name
				}
			)
			new_transaction.insert()
			bank_account.balance = transaction["balance"]
			bank_account.save()
			result.append(new_transaction.name)
		
		except Exception:
			frappe.throw(_("Bank transaction creation error"), frappe.get_traceback(True))
	else:
		result.append(frappe.get_doc(MOOTA_BANK_TRANSACTION, exist_transaction).name)
	return result

def safe_abs(val):
    try:
        return abs(float(val))
    except (TypeError, ValueError):
        return None
		
@frappe.whitelist()
def enqueue_synchronization():
	accounts = frappe.get_all(
		MOOTA_BANK_ACCOUNT, filters={"is_active": ["!=", ""]}, fields=["name", "bank", "bank_id"]
	)
	for account in accounts:
		# sync_transactions(bank_account=account.name, bank_id=account.bank_id)
		frappe.enqueue(
			"moota.moota.doctype.moota_settings.moota_settings.sync_transactions",
			bank_account=account.name,
			bank_id=account.bank_id,
		)
