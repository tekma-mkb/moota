
from moota.api.moota import Moota, MootaListResponse, TypedDict
ENDPOINT_MUTATION_INDEX = '/api/v2/mutation'
MUTATION_TYPE = {
    "CR": "Credit",
    "DB": "Debit"
}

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

class Mutation(Moota):
    def list(self, qs = None) -> MootaListResponse[MutationItem]:
        print(qs)
        return self.request(method="GET", url=ENDPOINT_MUTATION_INDEX, qs=qs)

