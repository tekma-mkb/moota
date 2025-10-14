import frappe
from frappe.integrations.utils import make_request
from typing import TypedDict, TypeVar, Generic, List
from urllib.parse import urlencode
T = TypeVar("T")  # T is the data type for each item in the `data` list

class MootaListResponse(TypedDict, Generic[T]):
    current_page: int
    data: List[T]
    page: int
    last_page: int
    per_page: int
    total: int

class Moota:
    def __init__(self, base_url, access_token):
        self.base_url = base_url
        self.access_token = access_token

    def request(self, url, method="GET", qs = None):
        headers = {
            "Authorization": f"Bearer {self.access_token}"
        }
        url = f"{self.base_url}{url}"
        if qs:
            url = f"{url}?{urlencode(qs)}"
        res = make_request(method, url, headers=headers)
        return res
    

class BankItem(TypedDict):
    bank_type: str
    bank_id: str
    balance: int
    atas_nama: str
    account_number: str
    icon: str
    label: str
    last_update: str

class MutationItem(TypedDict):
    bank_id: str
    mutation_id: str
    balance: int
    amount: str
    description: str
    date: str
    type: str
    account_number: str
    created_at: str

class MootaConnector:
    def __init__(self):
        settings = frappe.get_single("Moota Settings")
        self.client = Moota(base_url=settings.base_url, access_token=settings.get_password("api_token"))

    def bank_accounts(self) -> MootaListResponse[BankItem]:
        ENDPOINT_BANK_INDEX = "/api/v2/bank"
        return self.client.request(ENDPOINT_BANK_INDEX)
    
    def get_transactions(self, start_date, end_date, bank_id, page = 1) -> List[MutationItem]:
        transactions = []
        mutation = self.mutations(start_date=start_date, end_date=end_date, bank_id=bank_id, page=page)
        transactions += mutation["data"]
        if mutation["last_page"] > 1:
            while page < mutation["last_page"]:
                page += 1
                mutation = self.mutations(start_date=start_date, end_date=end_date, bank_id=bank_id, page=page)
                # print(mutation.data)
                transactions += mutation["data"]
        return transactions
    def mutations(self, start_date, end_date, bank_id, page = 1):
        ENDPOINT_MUTATION_INDEX = '/api/v2/mutation'
        qs = {
		"page": page,
		"bank": bank_id
        }
        if start_date:
            qs["end_date"] = end_date
            qs["start_date"] = start_date
        res = self.client.request(ENDPOINT_MUTATION_INDEX, qs=qs)
        return res
        
        
