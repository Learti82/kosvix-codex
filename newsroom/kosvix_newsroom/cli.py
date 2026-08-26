"""Command-line operations for setup, one-shot jobs, and the long-running scheduler."""

from __future__ import annotations

import argparse
import json
import time

from dotenv import load_dotenv


def parser() -> argparse.ArgumentParser:
    command = argparse.ArgumentParser(prog="kosvix-newsroom")
    command.add_argument("--env-file", default=".env", help="Path to the environment file")
    subcommands = command.add_subparsers(dest="command", required=True)
    add_source = subcommands.add_parser("source-add", help="Add or update an RSS source")
    add_source.add_argument("name")
    add_source.add_argument("feed_url")
    add_source.add_argument("--reliability", type=float, default=60)
    subcommands.add_parser("discover", help="Fetch active RSS feeds once")
    process = subcommands.add_parser("process", help="Process queued story clusters")
    process.add_argument("--limit", type=int, default=1)
    subcommands.add_parser("run-once", help="Discover then process all currently queued items")
    subcommands.add_parser("scheduler", help="Run continuously at the configured interval")
    subcommands.add_parser("status", help="Show queue health")
    subcommands.add_parser("health", help="Check Ollama and WordPress connections")
    return command


def output(value: object) -> None:
    print(json.dumps(value, ensure_ascii=False, indent=2, default=str))


def main() -> None:
    args = parser().parse_args()
    load_dotenv(args.env_file)
    from .config import Settings
    from .orchestrator import Orchestrator
    from .wordpress import WordPressClient

    settings = Settings()
    newsroom = Orchestrator(settings)

    if args.command == "source-add":
        source_id = newsroom.db.add_source(args.name, args.feed_url, args.reliability)
        output({"source_id": source_id, "name": args.name})
    elif args.command == "discover":
        output(newsroom.discover())
    elif args.command == "process":
        results = []
        for _ in range(max(1, args.limit)):
            result = newsroom.process_next()
            if result is None:
                break
            results.append(result)
        output(results)
    elif args.command == "run-once":
        discovery = newsroom.discover()
        results = []
        while True:
            result = newsroom.process_next()
            if result is None:
                break
            results.append(result)
        output({"discovery": discovery, "stories": results})
    elif args.command == "scheduler":
        print(f"KOSVIX scheduler started; interval={settings.discovery_interval_seconds}s")
        while True:
            try:
                output(newsroom.discover())
                while newsroom.process_next() is not None:
                    pass
            except Exception as exc:  # noqa: BLE001 - scheduler must survive one failed cycle
                output({"status": "cycle_failed", "error": str(exc)})
            time.sleep(max(60, settings.discovery_interval_seconds))
    elif args.command == "status":
        output(newsroom.status())
    elif args.command == "health":
        result = {"ollama": newsroom.provider.healthcheck(), "wordpress": "not_configured"}
        if settings.wordpress_ready:
            user = WordPressClient(
                settings.wordpress_url, settings.wordpress_user, settings.wordpress_app_password
            ).healthcheck()
            result["wordpress"] = {"connected": True, "user": user.get("name")}
        output(result)


if __name__ == "__main__":
    main()
