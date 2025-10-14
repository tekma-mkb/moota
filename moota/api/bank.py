BANK_TYPES = [
    "bca",
    "bcaGiro",
    "bcaSyariahV2",
    "bniBisnisSyariahV2",
    "bniBisnisV2",
    "bniSyariahV2",
    "bniV2",
    "bri",
    "briCmsV2",
    "briGiro",
    "briSyariah",
    "briSyariahCmsV2",
    "bsi",
    "bsiGiro",
    "gojek",
    "mandiriBisnisV2",
    "mandiriMcm2V2",
    "mandiriMcmV2",
    "mandiriOnlineV2",
    "mandiriSyariah",
    "mandiriSyariahBisnis",
    "mandiriSyariahMcm",
    "mayBank",
    "megaSyariahCms",
    "muamalatV2",
    "ovo"
]

ENDPOINT_BANK_INDEX = "/api/v2/bank"
ENDPOINT_BANK_STORE = "/api/v2/bank/store"
ENDPOINT_BANK_UPDATE = "/api/v2/bank/update/{bank_id}"
ENDPOINT_BANK_REFRESH_MUTATION = "/api/v2/bank/{bank_id}/refresh"
ENDPOINT_BANK_DESTROY = "/api/v2/bank/{bank_id}/destroy"
ENDPOINT_BANK_EWALLET_REQUEST_OTP = "/api/v2/bank/request/otp/{bank_id}"
ENDPOINT_BANK_EWALLET_VERIFICATION_OTP = "/api/v2/bank/verification/otp/{bank_id}"

from moota.api.moota import Moota, MootaListResponse, TypedDict
import datetime
class BankItem(TypedDict):
    bank_type: str
    bank_id: str
    balance: int
    atas_nama: str
    account_number: str
    icon: str
    label: str
    last_update: str

class Bank(Moota):
    def list(self) -> MootaListResponse[BankItem]:
        return self.request(ENDPOINT_BANK_INDEX)

