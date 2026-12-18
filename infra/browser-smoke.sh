#!/usr/bin/env bash
set -euo pipefail

origin=${1:-http://127.0.0.1:8080}
browser=${BROWSER_BIN:-chromium}

check_heading() {
    local path=$1 expected=$2
    "$browser" --headless --disable-gpu --no-first-run --virtual-time-budget=5000 --dump-dom "${origin%/}$path" |
        node -e '
            let html = "";
            process.stdin.on("data", chunk => html += chunk);
            process.stdin.on("end", () => {
                const [path, expected] = process.argv.slice(1);
                const headings = [...html.matchAll(/<h1\b[^>]*>([\s\S]*?)<\/h1>/g)].map(match => match[1].replace(/<[^>]*>/g, "").trim());
                if (!headings.includes(expected)) {
                    console.error(path + ": título esperado ausente: " + expected);
                    process.exitCode = 1;
                    return;
                }
                console.log(path + ": " + expected);
            });
        ' "$path" "$expected"
}

check_heading / 'Encontre a peça.Descubra o fornecedor.'
check_heading /busca 'Entrar na sua conta'
check_heading /cadastro 'Criar conta de lojista'
check_heading /uso-e-privacidade 'Uso e privacidade'
check_heading /admin/metrics 'Entrar na administração'
