// frappe.listview_settings["Moota Bank Account"] = {
//     add_fields: ["bank_logo"],
//     refresh: function(listview) {
        
//         listview.page.add_inner_button("Update", function(frm) {
//             frappe.call({
//                 method: "moota.moota.doctype.moota_akun.moota_bank_account.sync",
//                 callback(res){
//                     frappe.msgprint(res.message)
//                     listview.refresh()
//                 }
//             })
//         });
//     },
//     formatters:{
//         // account_number(val, field, doc){
//         //     let html = `
//         //     <div class="flex flex-start" style="gap:0.25rem;">
//         //         <div class="flex shrink md:flex-shrink-0">
//         //             <img src="https://app.moota.co/images/icon-bank-bcaV3.png" style="max-height:20px; max-width:60px;" alt="">
//         //         </div>
//         //         <div class="flex flex-column" style="gap:0.25rem;">
//         //             <div class="font-normal text-sm leading-[21px] text-[#374151]">
//         //                 RIZKAHAR0908
//         //             </div>
//         //             <div class="font-normal text-sm leading-[21px] text-[#374151]">
//         //                 7390522163
//         //             </div>
//         //         </div>
//         //     </div>
//         // `
//         // return html
//         // },
//         // name(val){
//         //     return "asfd"
//         // }
//     }
// }