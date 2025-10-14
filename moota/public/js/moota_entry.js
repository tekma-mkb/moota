frappe.ui.form.on("Journal Entry", {
  setup(frm) {
    frm.moota = new MootaEntry(frm); // attach to frm
  },

  refresh(frm) {
    frm.moota.get_moota_transaction();
    frm.moota.disabled_field();
  },

  moota_transaction(frm) {
    frm.moota.get_moota_transaction();
  },
});


frappe.ui.form.on("Payment Entry", {
  setup(frm) {
    frm.moota = new MootaEntry(frm); // attach to frm
  },

  refresh(frm) {
    frm.moota.get_moota_transaction();
    frm.moota.disabled_field();
  },

  moota_transaction(frm) {
    frm.moota.get_moota_transaction();
  },
});


class MootaEntry {
  constructor(frm) {
    this.frm = frm;
  }

  make_disabled_field(name) {
	setTimeout(() => {
		this.frm.get_field(name)?.$input?.attr("disabled", true)
	}, 100)
	
  }

  disabled_field() {
    this.make_disabled_field("moota_amount");
    this.make_disabled_field("moota_amount_allocated");
    this.make_disabled_field("moota_amount_unallocated");
    this.make_disabled_field("moota_description");
  }

  set_value(name, value) {
    let field = this.frm.get_field(name);
    field.value = value;
    if (!field?.$input && field?.$input_wrapper) {
      
      if(!isNaN(Number(value))){
        field.$input_wrapper.find(".control-value").text(format_currency(value));
      }
    } else {
      this.frm.set_value(name, value);
    }
	this.make_disabled_field(name)
  }

  get_moota_transaction() {
    if (!this.frm.doc.moota_transaction) return;
    frappe.db
      .get_doc("Moota Bank Transaction", this.frm.doc.moota_transaction)
      .then((doc) => {
        this.set_value("moota_amount", doc.amount || 0);
        this.set_value("moota_amount_allocated", doc.amount_allocated || 0);
        this.set_value(
          "moota_amount_unallocated",
          doc.amount - doc.amount_allocated || 0
        );
        this.set_value("moota_description", doc.description);
        if(this.frm.doctype == "Payment Entry"){
          this.frm.set_value("reference_no", doc.transaction_id)
          this.frm.set_value("reference_date", doc.trx_datetime)
        }
        if(this.frm.doctype == "Journal Entry"){
          this.frm.set_value("cheque_no", doc.transaction_id)
          this.frm.set_value("cheque_date", doc.trx_datetime)
        }
      });
  }
}
