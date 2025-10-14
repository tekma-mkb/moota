// // Custom JS to override number card formatting
// frappe.after_ajax(() => {
//     if (frappe.widget && frappe.widget.NumberCard) {
//         console.log("called");

//         const originalMake = frappe.widget.NumberCard.prototype.make_number;

//         frappe.widget.NumberCard.prototype.make_number = function(value) {
//             // show full numeric value
//             this.number = value;
//             if (this.number_element) {
//                 this.number_element.innerText = value.toLocaleString(); // add commas
//             }
//         };
//     }
// });

// frappe.provide("frappe.desk");

// frappe.override_number_card = true;

frappe.widget.widget_factory.number_card.prototype.set_formatted_number = function (df, doc) {
	// Your custom code to disable shortening
	let formatted_val = Number(this.number).toLocaleString(undefined, {
		maximumFractionDigits: 2,
	});

	if (this.card_doc.currency) {
		this.formatted_number = format_currency(this.number, this.card_doc.currency);
		return;
	}

	this.formatted_number = formatted_val;
};

frappe.widget.widget_factory.quick_list.prototype.set_body = function () {
	this.widget.addClass("quick-list-widget-box");

	this.render_loading_state();

	frappe.model.with_doctype(this.document_type, () => {
		let fields = ["name"];
		// get name of title field
		if (!this.title_field_name) {
			let meta = frappe.get_meta(this.document_type);
			this.title_field_name = (meta && meta.title_field) || "name";
		}

		if (this.title_field_name && this.title_field_name != "name") {
			fields.push(this.title_field_name);
		}
		if (!this.document_type == "Moota Bank Transcation") {
			// check doctype has status field
			this.has_status_field = frappe.meta.has_field(this.document_type, "status");

			if (this.has_status_field) {
				fields.push("status");
				fields.push("docstatus");
			}
		} else {
			fields.push("amount");
		}
		// add workflow state field if workflow exist & is active
		let workflow_fieldname = frappe.workflow.get_state_fieldname(this.document_type);
		workflow_fieldname && fields.push(workflow_fieldname);
		fields.push("modified");

		let add_fields = frappe.listview_settings?.[this.document_type]?.add_fields;
		if (Array.isArray(add_fields)) {
			fields.push(...add_fields);
			fields = [...new Set(fields)];
		}

		let quick_list_filter = frappe.utils.process_filter_expression(this.quick_list_filter);

		let args = {
			method: "frappe.desk.reportview.get",
			args: {
				doctype: this.document_type,
				fields: fields,
				filters: quick_list_filter,
				order_by: "modified desc",
				start: 0,
				page_length: 4,
			},
		};

		frappe.call(args).then((r) => {
			if (!r.message) return;
			let data = r.message;
			this.body.empty();
			data = !Array.isArray(data) ? frappe.utils.dict(data.keys, data.values) : data;

			if (!data.length) {
				this.render_no_data_state();
				return;
			}

			this.quick_list = data.map((doc) => this.setup_quick_list_item(doc));
			this.quick_list.forEach(($quick_list_item) => $quick_list_item.appendTo(this.body));
		});
	});
};

frappe.widget.widget_factory.quick_list.prototype.setup_quick_list_item = function (doc) {
	const indicator = frappe.get_indicator(doc, this.document_type);

	let $quick_list_item = $(`
			<div class="quick-list-item">
				<div class="ellipsis left">
					<div class="ellipsis title"
						title="${strip_html(doc[this.title_field_name])}">
						${strip_html(doc[this.title_field_name])}
					</div>
					<div class="timestamp text-muted">
						${frappe.datetime.prettyDate(doc.modified)}
					</div>
				</div>
			</div>
		`);

	if (indicator) {
		$(`
				<div class="status indicator-pill ${indicator[1]} ellipsis">
					${indicator[0]}
				</div>
			`).appendTo($quick_list_item);
	} else if (doc.amount) {
		$(`<div class="ellipsis">
                ${format_currency(doc.amount)}
                </div>`).appendTo($quick_list_item);
	}

	let icon_to_append = `<div class="right-arrow">${frappe.utils.icon("right", "xs")}</div>`;
	if (frappe.utils.is_rtl(frappe.boot.lang)) {
		icon_to_append = `<div class="left-arrow">${frappe.utils.icon("left", "xs")}</div>`;
	}
	$(icon_to_append).appendTo($quick_list_item);

	$quick_list_item.click((e) => {
		if (e.ctrlKey || e.metaKey) {
			frappe.open_in_new_tab = true;
		}
		frappe.set_route(`${frappe.utils.get_form_link(this.document_type, doc.name)}`);
	});

	return $quick_list_item;
};

// import Block from "./block.js";
// export default class QuickList extends Block {
//     static get toolbox() {
//         return {
//             title: "Quick List",
//             icon: frappe.utils.icon("list", "sm"),
//         };
//     }

//     static get isReadOnlySupported() {
//         return true;
//     }

//     constructor({ data, api, config, readOnly, block }) {
//         super({ data, api, config, readOnly, block });
//         this.col = this.data.col ? this.data.col : "4";
//         this.allow_customization = !this.readOnly;
//         this.options = {
//             allow_sorting: this.allow_customization,
//             allow_create: this.allow_customization,
//             allow_delete: this.allow_customization,
//             allow_hiding: false,
//             allow_edit: true,
//             allow_resize: true,
//             min_width: 4,
//             max_widget_count: 2,
//         };
//     }

//     render() {

//     }

//     validate(savedData) {
//         if (!savedData.quick_list_name) {
//             return false;
//         }

//         return true;
//     }

//     save() {
//         return {
//             quick_list_name: this.wrapper.getAttribute("quick_list_name"),
//             col: this.get_col(),
//             new: this.new_block_widget,
//         };
//     }
// }
