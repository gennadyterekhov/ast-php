import json
from pathlib import Path
import subprocess
import tempfile
import unittest


CLI = Path(__file__).resolve().parents[1] / "ast-php.php"


class InvalidUTF8Test(unittest.TestCase):
    def test_binary_string_literal_is_serializable(self):
        with tempfile.TemporaryDirectory() as directory:
            root = Path(directory)
            (root / "binary.php").write_text(
                '<?php return ["\\xFF", "Привет"];', encoding="utf-8"
            )

            for path in ("binary.php", "."):
                with self.subTest(path=path):
                    result = subprocess.run(
                        ["php", str(CLI), path], cwd=root, capture_output=True, text=True
                    )
                    self.assertEqual(result.returncode, 0, result.stderr)
                    self.assertEqual(result.stderr, "")
                    tree = json.loads(result.stdout)
                    if path == ".":
                        tree = tree["binary.php"]
                    items = tree[0]["expr"]["items"]
                    self.assertEqual([item["value"]["value"] for item in items], ["\ufffd", "Привет"])


if __name__ == "__main__":
    unittest.main()
