class Moota {
	constructor(parent) {
		this.frm = parent;
	}

	async get_bank_accounts() {
		const res = await this.frm.call("get_bank_accounts").then((res) => res.message);
		if (res.data) {
			return res.data;
		}
		return false;
	}

	async dialog_accounts() {
		const accounts = await this.get_bank_accounts();

		if (!accounts || accounts.length === 0) {
			frappe.msgprint("No accounts found.");
			return;
		}

		const html = accounts
			.map(
				(account, i) => `
        <label for="acc_${i}" style="
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px;
            border-bottom: 1px solid #e2e2e2;
            cursor: pointer;
        ">
            <div style="display: flex; align-items: flex-start;">
                <input type="radio"
                       id="acc_${i}"
                       name="moota_account"
                       data-id="${account.bank_id}"
                       data-label="${account.label}"
                       style="margin-top: 4px; margin-right: 12px;" />
                <div>
                    <div style="font-weight: 600; font-size: 14px;">${account.label}</div>
                    <div style="color: #888; font-size: 13px;">
                        ${account.atas_nama} &middot; ${account.account_number}
                    </div>
                </div>
            </div>
            <div style="text-align: right; font-weight: bold; color: green; font-size: 14px;">
                <div>&nbsp;</div>
                <div>${frappe.format(Number(account.balance), { fieldtype: "Currency" })}</div>
            </div>
        </label>
    `
			)
			.join("");

		const dialog = new frappe.ui.Dialog({
			title: "Moota Bank Accounts",
			fields: [
				{
					fieldtype: "HTML",
					fieldname: "accounts_html",
					options: html,
				},
			],
			primary_action_label: "Link Selected",
			primary_action: async () => {
				const me = this;
				const selectedRadio = dialog.$wrapper
					.find('input[name="moota_account"]:checked')
					.get(0);
				if (!selectedRadio) {
					frappe.msgprint("Please select one account.");
					return;
				}
				const selectedId = selectedRadio.dataset.id;
				const selectedAccount = accounts.filter((acc) => acc.bank_id == selectedId);
				// Kirim seluruh object akun terpilih ke backend
				await this.frm.call({
					method: "add_bank_accounts",
					args: { accounts: selectedAccount },
					callback: () => {
						frappe.msgprint("Accounts linked successfully.");
						dialog.hide();
					},
				});
			},
		});

		dialog.show();
	}
}

frappe.ui.form.on("Moota Settings", {
	refresh(frm) {
		frm.add_custom_button(__("Link a new bank account"), () => {
			new Moota(frm).dialog_accounts();
		});
		frm.add_custom_button(__("Sync Now"), () => {
			frm.call({
				method: "enqueue_synchronization",
				freeze: true,
				callback: () => {
					let bank_transaction_link = frappe.utils.get_form_link(
						"Bank Transaction",
						"",
						true,
						__("Bank Transaction")
					);

					frappe.msgprint({
						title: __("Sync Started"),
						message: __(
							"The sync has started in the background, please check the {0} list for new records.",
							[bank_transaction_link]
						),
						alert: 1,
					});
				},
			});
		}).addClass("btn-primary");
	},
});
