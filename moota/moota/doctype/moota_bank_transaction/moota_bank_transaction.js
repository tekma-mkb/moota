frappe.ui.form.on("Moota Bank Transaction", {
	refresh(frm) {
		// frappe.model.can_create("Journal Entry")
		MootaBankTransactions.make_button(frm, "Payment Entry");
		MootaBankTransactions.make_button(frm, "Journal Entry");
	},
});

const MootaBankTransactions = {
	make_journal_entry(name) {
		// /home/efendi/Projects/mkb/frappe_moota/apps/erpnext/erpnext/accounts/doctype/journal_entry/journal_entry.py
		frappe.new_doc(name, {
			moota_transaction: this.frm.doc.name,
		});
	},
	make_button(frm, name) {
		this.frm = frm
		if (frappe.model.can_create(name)) {
			frm.add_custom_button(
				__(name),
				() => this.make_journal_entry(name),
				__("Create")
			);
		}
	},
};
