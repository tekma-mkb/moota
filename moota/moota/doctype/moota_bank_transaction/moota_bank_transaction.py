# Copyright (c) 2025, MKB and contributors
# For license information, please see license.txt

import frappe
from frappe.model.document import Document
from moota.api.mutation import Mutation, MUTATION_TYPE
from frappe.utils import now

MOOTA_BANK_TRANSACTION = "Moota Bank Transaction"
MOOTA_TRANSACTION_TYPE = {
	"DB": "Withdraw",
	"CR": "Deposit"
}
import frappe
from frappe.model.document import Document
from frappe.model.naming import make_autoname
from frappe.utils import formatdate

class MootaBankTransaction(Document):
	def autoname(self):
		# If DocType has no autoname pattern set in settings
		if not (self.meta.get("autoname") or "").strip():
			bank_name = frappe.get_value("Moota Bank Account", self.bank_account, "bank")
			# Format date (e.g., 2025-08-11 -> 11/08/2025)
			formatted_date = formatdate(self.trx_datetime, "dd/MM/yyyy")
			# Create a custom naming series pattern
			series = f"M{bank_name}-{formatted_date}-.##"
			# Assign generated name
			self.name = make_autoname(series)
		else:
			# Use DocType's configured autoname pattern
			self.name = make_autoname(self.meta.autoname)
	def set_user_and_timestamp(self):
		self._original_modified = self.modified
		if not self.modified:
			self.modified = now()
		self.modified_by = frappe.session.user

		# We'd probably want the creation and owner to be set via API
		# or Data import at some point, that'd have to be handled here
		if not self.creation:
			if self.is_new() and not (
				frappe.flags.in_install or frappe.flags.in_patch or frappe.flags.in_migrate
			):
				self.creation = self.modified
				self.owner = self.modified_by

		for d in self.get_all_children():
			d.modified = self.modified
			d.modified_by = self.modified_by
			if not d.owner:
				d.owner = self.owner
			if not d.creation:
				d.creation = self.creation

		frappe.flags.currently_saving.append((self.doctype, self.name))

def update_allocated_on_submit(doc, method):
	"""update moota bank transaction based on journal/payment entry"""
	remove_moota_transactio_field(doc, method)
	if doc.moota_transaction: 
		transaction = frappe.get_doc(MOOTA_BANK_TRANSACTION, doc.moota_transaction)
		unallocated = transaction.amount - transaction.amount_allocated
		transaction.amount_allocated += get_allocated_amount_and_validate(doc, unallocated)
		amount_allocated_percent = ((transaction.amount_allocated / transaction.amount) * 100)
		transaction.amount_allocated_percent = amount_allocated_percent
		if amount_allocated_percent == 100:
			transaction.status = "Journaled"
		transaction.save()

def get_allocated_amount_and_validate(doc, unallocated):
	allocated_amount = 0
	if doc.doctype == "Payment Entry":
		allocated_amount = doc.paid_amount
		if allocated_amount > unallocated:
			frappe.throw("Paid Amount Can't Over UnAllocated Moota amount")
	if doc.doctype == "Journal Entry":
		allocated_amount = doc.total_debit
		if doc.total_debit > unallocated or doc.total_credit > unallocated:
				frappe.throw("Credit/Debit Can't Over UnAllocated Moota amount")
	return allocated_amount

def update_allocated_on_cancel(doc, method):
	if doc.moota_transaction: 
		transaction = frappe.get_doc(MOOTA_BANK_TRANSACTION, doc.moota_transaction)
		allocated = transaction.amount_allocated - get_allocated_amount_and_validate(doc, transaction.amount)
		transaction.amount_allocated = allocated if allocated >= 0 else 0
		transaction.amount_allocated_percent = ((transaction.amount_allocated / transaction.amount) * 100)
		transaction.status = "Unjournal"
		transaction.save()

def remove_moota_transactio_field(doc, method):
	doc.moota_amount = None
	doc.moota_amount_allocated = None
	doc.moota_amount_unallocated = None


@frappe.whitelist()
def mark_as_validated(docs):
	if isinstance(docs, str):
		docs = frappe.parse_json(docs)
	
	for name in docs:
			doc = frappe.get_doc(MOOTA_BANK_TRANSACTION, name)
			doc.validated = True
			doc.save()
	frappe.db.commit()