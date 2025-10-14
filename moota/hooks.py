app_name = "moota"
app_title = "Moota"
app_publisher = "MKB"
app_description = "Moota integration frappe-erpnext"
app_email = "web.madinakebab@gmail.com"
app_license = "mit"

# Apps
# ------------------

# required_apps = []

# Each item in the list will be shown as an app in the apps page
# add_to_apps_screen = [
# 	{
# 		"name": "moota",
# 		"logo": "/assets/moota/logo.png",
# 		"title": "Moota",
# 		"route": "/moota",
# 		"has_permission": "moota.api.permission.has_app_permission"
# 	}
# ]

# Includes in <head>
# ------------------

# include js, css files in header of desk.html
# app_include_css = "/assets/moota/css/moota.css"
app_include_js = [
    "/assets/moota/js/timer.js",
    "/assets/moota/js/number_card_currency.js"
]

# include js, css files in header of web template
# web_include_css = "/assets/moota/css/moota.css"
# web_include_js = "/assets/moota/js/moota.js"

# include custom scss in every website theme (without file extension ".scss")
# website_theme_scss = "moota/public/scss/website"

# include js, css files in header of web form
# webform_include_js = {"doctype": "public/js/doctype.js"}
# webform_include_css = {"doctype": "public/css/doctype.css"}

# include js in page
# page_js = {"page" : "public/js/file.js"}

# include js in doctype views
doctype_js = {
    "Journal Entry" : "public/js/moota_entry.js",
    "Payment Entry": "public/js/moota_entry.js"
}
# doctype_list_js = {"doctype" : "public/js/doctype_list.js"}
# doctype_tree_js = {"doctype" : "public/js/doctype_tree.js"}
# doctype_calendar_js = {"doctype" : "public/js/doctype_calendar.js"}

# Svg Icons
# ------------------
# include app icons in desk
# app_include_icons = "moota/public/icons.svg"

# Home Pages
# ----------

# application home page (will override Website Settings)
# home_page = "login"

# website user home page (by Role)
# role_home_page = {
# 	"Role": "home_page"
# }

# Generators
# ----------

# automatically create page for each record of this doctype
# website_generators = ["Web Page"]

# Jinja
# ----------

# add methods and filters to jinja environment
# jinja = {
# 	"methods": "moota.utils.jinja_methods",
# 	"filters": "moota.utils.jinja_filters"
# }

# Installation
# ------------

# before_install = "moota.install.before_install"
# after_install = "moota.install.after_install"

# Uninstallation
# ------------

# before_uninstall = "moota.uninstall.before_uninstall"
# after_uninstall = "moota.uninstall.after_uninstall"

# Integration Setup
# ------------------
# To set up dependencies/integrations with other apps
# Name of the app being installed is passed as an argument

# before_app_install = "moota.utils.before_app_install"
# after_app_install = "moota.utils.after_app_install"

# Integration Cleanup
# -------------------
# To clean up dependencies/integrations with other apps
# Name of the app being uninstalled is passed as an argument

# before_app_uninstall = "moota.utils.before_app_uninstall"
# after_app_uninstall = "moota.utils.after_app_uninstall"

# Desk Notifications
# ------------------
# See frappe.core.notifications.get_notification_config

# notification_config = "moota.notifications.get_notification_config"

# Permissions
# -----------
# Permissions evaluated in scripted ways

# permission_query_conditions = {
# 	"Event": "frappe.desk.doctype.event.event.get_permission_query_conditions",
# }
#
# has_permission = {
# 	"Event": "frappe.desk.doctype.event.event.has_permission",
# }

# DocType Class
# ---------------
# Override standard doctype classes

# override_doctype_class = {
# 	"Bank Statement Import": "moota.overrides.bank_statement_import.BankStatementImport"
# }

# Document Events
# ---------------
# Hook on document methods and events

doc_events = {
# 	"*": {
# 		"on_update": "method",
# 		"on_cancel": "method",
# 		"on_trash": "method"
# 	}
    "Journal Entry": {
        "on_submit": "moota.moota.doctype.moota_bank_transaction.moota_bank_transaction.update_allocated_on_submit",
        "on_cancel": "moota.moota.doctype.moota_bank_transaction.moota_bank_transaction.update_allocated_on_cancel"
        # "on_update": "moota.moota.doctype.moota_bank_transaction.moota_bank_transaction.remove_moota_transactio_field",
        # or "on_submit": "your_app.your_module.journal_entry.on_submit"
    },
    "Payment Entry": {
        "on_submit": "moota.moota.doctype.moota_bank_transaction.moota_bank_transaction.update_allocated_on_submit",
        "on_cancel": "moota.moota.doctype.moota_bank_transaction.moota_bank_transaction.update_allocated_on_cancel"
        # "on_update": "moota.moota.doctype.moota_bank_transaction.moota_bank_transaction.remove_moota_transactio_field",
        # or "on_submit": "your_app.your_module.journal_entry.on_submit"
    }
}

# Scheduled Tasks
# ---------------

scheduler_events = {
	"all": [
		"moota.moota.doctype.moota_settings.moota_settings.enqueue_synchronization"
    ],
	# "daily": [
	# 	"moota.tasks.daily"
	# ],
	# "hourly": [
	# 	"moota.tasks.hourly"
	# ],
	# "weekly": [
	# 	"moota.tasks.weekly"
	# ],
	# "monthly": [
	# 	"moota.tasks.monthly"
	# ],
}

# Testing
# -------

# before_tests = "moota.install.before_tests"

# Overriding Methods
# ------------------------------
#
# override_whitelisted_methods = {
# 	"frappe.desk.doctype.event.event.get_events": "moota.event.get_events"
# }
#
# each overriding function accepts a `data` argument;
# generated from the base implementation of the doctype dashboard,
# along with any modifications made in other Frappe apps
# override_doctype_dashboards = {
# 	"Task": "moota.task.get_dashboard_data"
# }

# exempt linked doctypes from being automatically cancelled
#
# auto_cancel_exempted_doctypes = ["Auto Repeat"]

# Ignore links to specified DocTypes when deleting documents
# -----------------------------------------------------------

# ignore_links_on_delete = ["Communication", "ToDo"]

# Request Events
# ----------------
# before_request = ["moota.utils.before_request"]
# after_request = ["moota.utils.after_request"]

# Job Events
# ----------
# before_job = ["moota.utils.before_job"]
# after_job = ["moota.utils.after_job"]

# User Data Protection
# --------------------

# user_data_fields = [
# 	{
# 		"doctype": "{doctype_1}",
# 		"filter_by": "{filter_by}",
# 		"redact_fields": ["{field_1}", "{field_2}"],
# 		"partial": 1,
# 	},
# 	{
# 		"doctype": "{doctype_2}",
# 		"filter_by": "{filter_by}",
# 		"partial": 1,
# 	},
# 	{
# 		"doctype": "{doctype_3}",
# 		"strict": False,
# 	},
# 	{
# 		"doctype": "{doctype_4}"
# 	}
# ]

# Authentication and authorization
# --------------------------------

# auth_hooks = [
# 	"moota.auth.validate"
# ]

# Automatically update python controller files with type annotations for this app.
# export_python_type_annotations = True

# default_log_clearing_doctypes = {
# 	"Logging DocType Name": 30  # days to retain logs
# }


fixtures = [
    # "Bank Account"
    {
        "dt": "Custom Field",
        "filters": [
            ["dt", "in", ["Bank Account", "Journal Entry", "Payment Entry"]],
            # ["fieldname", "in", ["mota_bank_id", "mota_last_update", "moota_integrations_section"]],
            # ["fieldname", "=",  "moota_bank_id"]
        ]
    }
]
