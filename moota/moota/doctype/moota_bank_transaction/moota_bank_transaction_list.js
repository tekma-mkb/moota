frappe.listview_settings["Moota Bank Transaction"] = {
	refresh: function (listview) {
		listview.page.add_inner_button("Sync", function (frm) {
			frappe.call({
				method: "moota.moota.doctype.moota_settings.moota_settings.enqueue_synchronization",
				callback() {
					frappe.msgprint({
						title: __("Sync Started"),
						message: __("The sync has started in the background"),
						alert: 1,
					});
					listview.refresh();
				},
			});
		});
	},
	formatters: {
		type(val) {
			return `<span class="ellipsis" title="Type: ${val}">
				<span class="filterable indicator-pill ${val == "Deposit"? 'green': 'red'} ellipsis" data-filter="type,=,${val}">
					<span class="ellipsis"> ${val} </span>
				</span>
			</span>`;
		},
        status(val) {
			return `<span class="ellipsis" title="Status: ${val}">
				<span class="filterable indicator-pill ${val == "Journaled"? 'blue': 'grey'} ellipsis" data-filter="status,=,${val}">
					<span class="ellipsis"> ${val} </span>
				</span>
			</span>`;
		},
		// account_number(val, field, doc){
		//     let html = `
		//     <div class="flex flex-start" style="gap:0.25rem;">
		//         <div class="flex shrink md:flex-shrink-0">
		//             <img src="https://app.moota.co/images/icon-bank-bcaV3.png" style="max-height:20px; max-width:60px;" alt="">
		//         </div>
		//         <div class="flex flex-column" style="gap:0.25rem;">
		//             <div class="font-normal text-sm leading-[21px] text-[#374151]">
		//                 RIZKAHAR0908
		//             </div>
		//             <div class="font-normal text-sm leading-[21px] text-[#374151]">
		//                 7390522163
		//             </div>
		//         </div>
		//     </div>
		// `
		// return html
		// },
		// name(val){
		//     return "asfd"
		// }
	},
    onload(listview) {
        
        listview.page.add_action_item(__('Mark as Validated'), function () {
            const selected = listview.get_checked_items();

            if (!selected.length) {
                frappe.msgprint(__('Please select at least one record.'));
                return;
            }

            frappe.call({
                method: 'moota.moota.doctype.moota_bank_transaction.moota_bank_transaction.mark_as_validated',
                args: {
                    docs: selected.map(d => d.name)
                },
                callback: function (r) {
                    if (!r.exc) {
                        frappe.show_alert({ message: __('Records updated'), indicator: 'green' });
                        listview.refresh();
                    }
                }
            });
        })
    }
};