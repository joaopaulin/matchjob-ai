<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🎯 JobMatch AI — Currículo e Candidatura Inteligente</title>
    <meta name="description" content="Gere automaticamente currículo adaptado, e-mail de candidatura, carta de apresentação e mensagem LinkedIn otimizados para cada vaga.">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background-color: #f4f6f9; }
        .textarea-col textarea {
            height: 60vh;
            resize: vertical;
        }
        #results { display: none; }
        .tab-pane pre {
            white-space: pre-wrap;
            word-break: break-word;
            font-family: inherit;
            max-height: 60vh;
            overflow-y: auto;
        }
        .copy-btn {
            position: absolute;
            top: 12px;
            right: 12px;
        }
        .tab-pane .position-relative {
            position: relative;
        }
    </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-dark bg-dark mb-4">
    <div class="container">
        <span class="navbar-brand mb-0 h1">🎯 JobMatch AI</span>
    </div>
</nav>

<div class="container">

    <!-- Textareas -->
    <div class="row g-3 mb-3">
        <div class="col-md-6 textarea-col">
            <label for="curriculo" class="form-label fw-semibold">📄 Seu Currículo</label>
            <textarea id="curriculo" class="form-control" placeholder="Cole aqui o conteúdo do seu currículo..."></textarea>
        </div>
        <div class="col-md-6 textarea-col">
            <label for="vaga" class="form-label fw-semibold">💼 Descrição da Vaga</label>
            <textarea id="vaga" class="form-control" placeholder="Cole aqui a descrição da vaga..."></textarea>
        </div>
    </div>

    <!-- Botão Gerar -->
    <div class="text-center mb-4">
        <button id="btn-gerar" class="btn btn-primary btn-lg px-5">
            <span id="btn-text">🚀 Gerar Materiais</span>
            <span id="btn-spinner" class="spinner-border spinner-border-sm ms-2 d-none" role="status" aria-hidden="true"></span>
        </button>
    </div>

    <!-- Alerta de erro -->
    <div id="error-alert" class="alert alert-danger d-none" role="alert"></div>

    <!-- Resultados -->
    <section id="results" class="mb-5">
        <h2 class="mb-3">📋 Materiais Gerados</h2>

        <ul class="nav nav-tabs" id="resultTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="tab-curriculo" data-bs-toggle="tab" data-bs-target="#pane-curriculo" type="button" role="tab">📄 Currículo Adaptado</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-email" data-bs-toggle="tab" data-bs-target="#pane-email" type="button" role="tab">✉️ E-mail</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-carta" data-bs-toggle="tab" data-bs-target="#pane-carta" type="button" role="tab">📝 Carta de Apresentação</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-linkedin" data-bs-toggle="tab" data-bs-target="#pane-linkedin" type="button" role="tab">💼 Mensagem LinkedIn</button>
            </li>
        </ul>

        <div class="tab-content mt-3" id="resultTabContent">

            <!-- Currículo Adaptado -->
            <div class="tab-pane fade show active" id="pane-curriculo" role="tabpanel">
                <div class="position-relative">
                    <pre id="content-curriculo" class="bg-light border rounded p-3"></pre>
                    <button class="btn btn-sm btn-outline-secondary copy-btn" data-target="content-curriculo">📋 Copiar</button>
                </div>
            </div>

            <!-- E-mail -->
            <div class="tab-pane fade" id="pane-email" role="tabpanel">
                <div class="position-relative">
                    <pre id="content-email" class="bg-light border rounded p-3"></pre>
                    <button class="btn btn-sm btn-outline-secondary copy-btn" data-target="content-email">📋 Copiar</button>
                </div>
            </div>

            <!-- Carta -->
            <div class="tab-pane fade" id="pane-carta" role="tabpanel">
                <div class="position-relative">
                    <pre id="content-carta" class="bg-light border rounded p-3"></pre>
                    <button class="btn btn-sm btn-outline-secondary copy-btn" data-target="content-carta">📋 Copiar</button>
                </div>
            </div>

            <!-- LinkedIn -->
            <div class="tab-pane fade" id="pane-linkedin" role="tabpanel">
                <div class="position-relative">
                    <pre id="content-linkedin" class="bg-light border rounded p-3"></pre>
                    <button class="btn btn-sm btn-outline-secondary copy-btn" data-target="content-linkedin">📋 Copiar</button>
                </div>
            </div>

        </div>
    </section>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
    'use strict';

    const STORAGE_KEY = 'jobmatch_curriculo';
    const elCurriculo = document.getElementById('curriculo');
    const elVaga      = document.getElementById('vaga');
    const btnGerar    = document.getElementById('btn-gerar');
    const btnText     = document.getElementById('btn-text');
    const btnSpinner  = document.getElementById('btn-spinner');
    const errorAlert  = document.getElementById('error-alert');
    const results     = document.getElementById('results');

    // ── Restaurar currículo do localStorage ─────────────────────────
    const saved = localStorage.getItem(STORAGE_KEY);
    if (saved) {
        elCurriculo.value = saved;
    }

    // ── Salvar currículo com debounce de 800ms ──────────────────────
    let debounceTimer = null;
    elCurriculo.addEventListener('input', function () {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(function () {
            localStorage.setItem(STORAGE_KEY, elCurriculo.value);
        }, 800);
    });

    // ── Mostrar erro ────────────────────────────────────────────────
    function showError(msg) {
        errorAlert.textContent = msg;
        errorAlert.classList.remove('d-none');
    }

    function hideError() {
        errorAlert.classList.add('d-none');
    }

    // ── Setar estado loading ────────────────────────────────────────
    function setLoading(loading) {
        btnGerar.disabled = loading;
        btnText.textContent = loading ? 'Gerando...' : '🚀 Gerar Materiais';
        btnSpinner.classList.toggle('d-none', !loading);
    }

    // ── Popular E-mail (1ª linha em bold como assunto) ──────────────
    function populateEmail(text) {
        const el = document.getElementById('content-email');
        const lines = text.split('\n');
        if (lines.length > 0) {
            const assunto = document.createElement('strong');
            assunto.textContent = lines[0];
            el.textContent = '';
            el.appendChild(assunto);
            if (lines.length > 1) {
                el.appendChild(document.createTextNode('\n' + lines.slice(1).join('\n')));
            }
        } else {
            el.textContent = text;
        }
    }

    // ── Gerar materiais ─────────────────────────────────────────────
    btnGerar.addEventListener('click', async function () {
        hideError();

        const curriculo = elCurriculo.value.trim();
        const vaga      = elVaga.value.trim();

        if (!curriculo || !vaga) {
            showError('Preencha ambos os campos: currículo e descrição da vaga.');
            return;
        }

        setLoading(true);
        results.style.display = 'none';

        try {
            const resp = await fetch('../src/generate.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ curriculo, vaga })
            });

            const data = await resp.json();

            if (!resp.ok) {
                showError(data.error || `Erro HTTP ${resp.status}`);
                return;
            }

            // Popular abas
            document.getElementById('content-curriculo').textContent = data.curriculo_adaptado;
            populateEmail(data.email);
            document.getElementById('content-carta').textContent = data.carta;
            document.getElementById('content-linkedin').textContent = data.linkedin;

            // Mostrar resultados e scroll suave
            results.style.display = 'block';
            window.scrollTo({ top: results.offsetTop - 20, behavior: 'smooth' });

            // Resetar para primeira aba
            const firstTab = document.getElementById('tab-curriculo');
            bootstrap.Tab.getOrCreateInstance(firstTab).show();

        } catch (err) {
            showError('Erro de conexão: ' + err.message);
        } finally {
            setLoading(false);
        }
    });

    // ── Botões Copiar ───────────────────────────────────────────────
    document.querySelectorAll('.copy-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const targetId = btn.getAttribute('data-target');
            const text = document.getElementById(targetId).textContent;

            navigator.clipboard.writeText(text).then(function () {
                const original = btn.textContent;
                btn.textContent = '✅ Copiado!';
                btn.classList.replace('btn-outline-secondary', 'btn-success');
                setTimeout(function () {
                    btn.textContent = original;
                    btn.classList.replace('btn-success', 'btn-outline-secondary');
                }, 2000);
            }).catch(function () {
                btn.textContent = '❌ Erro ao copiar';
                setTimeout(function () {
                    btn.textContent = '📋 Copiar';
                }, 2000);
            });
        });
    });

})();
</script>

</body>
</html>
