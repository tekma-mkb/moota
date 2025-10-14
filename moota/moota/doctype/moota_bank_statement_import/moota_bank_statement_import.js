// Copyright (c) 2025, MKB and contributors
// For license information, please see license.txt
let months = [
	"Januari",
	"Februari",
	"Maret",
	"April",
	"Mei",
	"Juni",
	"Juli",
	"Agustus",
	"September",
	"Oktober",
	"November",
	"Desember",
];
frappe.ui.form.on("Moota Bank Statement Import", {
	refresh(frm) {
		frm.set_value("year", new Date().getFullYear());
		frm.set_value("month", months[new Date().getMonth()]);
		if (frm.doc.bank_statement_import || frm.is_new()) return;
		frm.add_custom_button("Start Import", function () {
			frm.call({
				method: "start_import",
				args: {
					name: frm.doc.name,
				},
				callback(res) {
					const { message } = res;
					if (message.bank_statement_import) {
						frappe.set_route(
							"Form",
							"Bank Statement Import",
							message.bank_statement_import
						);
					} else {
						frappe.msgprint("Failed import");
					}
					console.log();
				},
			});
		});
	},
});
