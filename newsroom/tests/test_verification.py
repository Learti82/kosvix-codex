from kosvix_newsroom.agents.verification import VerificationAgent
from kosvix_newsroom.models import SourceDocument


class StubProvider:
    model = "test"

    def generate_json(self, system: str, prompt: str) -> dict:
        return {
            "confirmed_facts": ["Policia njoftoi për ngjarjen."],
            "uncertain_claims": [],
            "conflicts": [],
            "reasoning": "Dy burime pajtohen.",
        }


def document(name: str, text: str = "Policia njoftoi për ngjarjen.") -> SourceDocument:
    return SourceDocument(name, f"https://{name}.example/a", "Njoftim", text, reliability=80)


def test_one_source_can_never_auto_publish():
    result = VerificationAgent(StubProvider()).verify([document("one")])
    assert result.confidence <= 58
    assert result.requires_human_review is True


def test_sensitive_story_requires_review_even_with_two_sources():
    docs = [document("one", "U raportua një arrestim."), document("two", "Policia konfirmoi arrestim.")]
    result = VerificationAgent(StubProvider()).verify(docs)
    assert result.risk == "high"
    assert result.requires_human_review is True
