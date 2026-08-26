from kosvix_newsroom.orchestrator import title_similarity, title_tokens


def test_albanian_stopwords_are_removed():
    assert "dhe" not in title_tokens("Qeveria dhe Kuvendi në takim")


def test_similar_event_titles_cluster():
    first = "Aksident në Prishtinë, dy persona të lënduar"
    second = "Dy të lënduar nga aksidenti në Prishtinë"
    assert title_similarity(first, second) >= 0.32


def test_unrelated_titles_do_not_cluster():
    assert title_similarity("Kosova fiton ndeshjen", "Kuvendi miraton buxhetin") < 0.32
