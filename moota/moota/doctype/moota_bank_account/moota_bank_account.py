# Copyright (c) 2025, MKB and contributors
# For license information, please see license.txt

import frappe
import datetime
import dateutil
from frappe.model.document import Document
from moota.api.bank import Bank
MOOTA_BANK_ACCOUNT = "Moota Bank Account"

class MootaBankAccount(Document):
	pass