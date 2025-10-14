from frappe.integrations.utils import make_request
from typing import TypedDict, Union, Literal, TypeVar, Generic, List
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