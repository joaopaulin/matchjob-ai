# SDD — JobMatch AI

## 1. Visão Geral

**Nome:** JobMatch AI  
**Objetivo:** Receber o currículo do candidato e a descrição de uma vaga e gerar automaticamente: currículo adaptado em Markdown, e-mail de candidatura, carta de apresentação e mensagem para recrutador no LinkedIn.  
**Stack:** PHP puro (compatível com `php -S`), Bootstrap 5 via CDN, integração com Google Gemini API (gemini-1.5-flash).  
**Sem geração de PDF.** Saída em blocos `<pre>` para o usuário copiar livremente.

---

## 2. Estrutura de Arquivos

```
jobmatch/
├── public/                  ← document root (único diretório exposto pelo servidor web)
│   └── index.php            ← tela única (layout + resultados + JS inline)
├── src/
│   ├── generate.php         ← endpoint que chama a IA
│   └── lib/
│       ├── GeminiClient.php ← wrapper curl para Gemini API
│       └── Env.php          ← loader minimalista de .env sem Composer
├── .env                     ← credenciais reais — NUNCA versionado
├── .env.example             ← modelo público — versionado no GitHub
├── .gitignore
└── README.md
```

---

## 3. Segurança de Credenciais

### Princípio
O `.env` fica **fora do document root** (`public/`). Mesmo que o servidor web esteja mal configurado, o arquivo é fisicamente inacessível por URL.

### `.env` (não versionado)
```
GEMINI_API_KEY=sua_chave_real_aqui
GEMINI_MODEL=gemini-1.5-flash
```

### `.env.example` (versionado)
```
GEMINI_API_KEY=
GEMINI_MODEL=gemini-1.5-flash
```

### `.gitignore`
```
.env
```

### `lib/Env.php`
Loader sem dependências externas. Lê o `.env` linha a linha, ignora comentários (`#`) e linhas vazias, e popula `getenv()`. Chamado uma única vez no topo de `generate.php`:

```php
Env::load(__DIR__ . '/../../.env');
$apiKey = getenv('GEMINI_API_KEY');
$model  = getenv('GEMINI_MODEL') ?: 'gemini-1.5-flash';
```

### Camada extra no Apache (complementar, não substituta)
```apache
<Files ".env">
    Require all denied
</Files>
```

### Rodar em desenvolvimento
```bash
php -S localhost:8080 -t public/
```

---

## 4. Interface (`public/index.php`)

**Framework visual:** Bootstrap 5 via CDN.

**Layout:**

```
┌──────────────────────────────────────────────────┐
│  🎯 JobMatch AI          [navbar Bootstrap dark]  │
├─────────────────────┬────────────────────────────┤
│  textarea           │  textarea                  │
│  "Seu Currículo"    │  "Descrição da Vaga"        │
│  (altura: 60vh)     │  (altura: 60vh)             │
├─────────────────────┴────────────────────────────┤
│         [ 🚀 Gerar Materiais ]  (btn-primary lg)  │
├──────────────────────────────────────────────────┤
│  #results (inicialmente oculto)                  │
│                                                  │
│  Tabs Bootstrap:                                 │
│  [Currículo] [E-mail] [Carta] [LinkedIn]         │
│                                                  │
│  <pre class="bg-light p-3 rounded border">       │
│    conteúdo gerado...                            │
│  </pre>                                          │
│  [📋 Copiar]                                     │
└──────────────────────────────────────────────────┘
```

**Comportamento do front:**
- Ao carregar, JS restaura o textarea esquerdo do `localStorage` (chave: `jobmatch_curriculo`)
- A cada `input` no textarea esquerdo, salvar no `localStorage` com debounce de 800ms. O textarea da vaga não é salvo
- Ao clicar em "Gerar": botão entra em estado loading (`spinner-border` Bootstrap), JS faz `fetch` POST para `../src/generate.php`
- Ao receber resposta: `window.scrollTo` suave até `#results`, seção torna-se visível, tabs populadas
- Botão "📋 Copiar" em cada tab usa `navigator.clipboard.writeText()`
- Em caso de erro da API: exibir alerta Bootstrap `alert-danger` abaixo do botão

**Estilo do `<pre>`:**
```html
<pre class="bg-light border rounded p-3"
     style="white-space: pre-wrap; word-break: break-word; font-family: inherit;">
```
`font-family: inherit` garante fonte Bootstrap em vez de monospace, ficando mais legível.

---

## 5. Endpoint `src/generate.php`

**Método:** POST  
**Content-Type esperado:** `application/json`

**Input JSON:**
```json
{ "curriculo": "...", "vaga": "..." }
```

**Output JSON (sucesso):**
```json
{
  "curriculo_adaptado": "markdown",
  "email": "texto sem markdown, assunto na 1ª linha",
  "carta": "markdown",
  "linkedin": "texto sem markdown"
}
```

**Output JSON (erro):**
```json
{ "error": "mensagem descritiva" }
```

**Validações:**
- Ambos os campos obrigatórios e não-vazios
- Sem limite prático de caracteres (Gemini 1.5 Flash suporta até 1M tokens)
- Rejeitar inputs acima de 100.000 caracteres por campo apenas como proteção contra abuso absurdo
- Retornar HTTP 400 para input inválido, HTTP 500 para erro da IA

**Tratamento da resposta da IA:**
- Remover eventuais cercas de markdown (` ```json ``` `) com `preg_replace` antes do `json_decode`
- Se `json_decode` falhar, retornar HTTP 500 com mensagem de erro

---

## 6. Prompt enviado à IA

Enviado como mensagem `user` única. O PHP substitui `{CURRICULO}` e `{VAGA}` antes de enviar:

```
Você é um especialista em RH, recrutamento e redação profissional.

Abaixo estão o CURRÍCULO DO CANDIDATO e a DESCRIÇÃO DA VAGA.

Gere SOMENTE um JSON válido (sem markdown, sem blocos de código, sem explicações)
com exatamente estes 4 campos:

1. "curriculo_adaptado": Reescreva o currículo em Markdown, reorganizando e
   destacando as experiências, habilidades e conquistas que mais se alinham
   com a vaga. IMPORTANTE: não invente nada e não remova nenhuma informação
   presente no currículo original. Apenas reordene seções e ajuste ênfases.

2. "email": Texto corrido sem markdown. A primeira linha deve ser o assunto
   (ex: "Assunto: ..."). Depois o corpo do e-mail com parágrafos separados,
   vendendo o candidato como altamente adequado para a vaga.

3. "carta": Carta de apresentação formal em Markdown, baseada estritamente
   nas informações do currículo, direcionada à empresa/vaga descrita.

4. "linkedin": Mensagem curta e direta (máx. 300 caracteres) para enviar
   a um recrutador no LinkedIn, sem markdown, em tom profissional e humano.

Idioma de toda a resposta: o mesmo idioma usado na descrição da vaga.

---
CURRÍCULO DO CANDIDATO:
{CURRICULO}

---
DESCRIÇÃO DA VAGA:
{VAGA}
```

---

## 7. `src/lib/GeminiClient.php`

**Configuração:**
```php
// Carregada via Env.php — sem constantes hardcoded
$apiKey   = getenv('GEMINI_API_KEY');
$model    = getenv('GEMINI_MODEL') ?: 'gemini-1.5-flash';
$endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";
```

**Método:** `generate(string $prompt): string`
- Monta payload JSON para a API Gemini
- Executa via `curl` com timeout de 60s
- Extrai `candidates[0].content.parts[0].text` da resposta
- Lança `RuntimeException` se HTTP != 200 ou estrutura inesperada

---

## 8. Exibição dos Resultados

Quatro abas Bootstrap (`nav-tabs`):

| Aba | Campo JSON | Observação |
|-----|-----------|------------|
| 📄 Currículo Adaptado | `curriculo_adaptado` | Markdown bruto no `<pre>` |
| ✉️ E-mail | `email` | 1ª linha em `<strong>` como assunto |
| 📝 Carta de Apresentação | `carta` | Markdown bruto no `<pre>` |
| 💼 Mensagem LinkedIn | `linkedin` | Texto puro |

---

## 9. README.md

O README do repositório deve conter as seguintes seções:

### Título
```
# 🎯 JobMatch AI
```

### Descrição
Parágrafo explicando que o JobMatch AI é uma ferramenta web que recebe o currículo do candidato e a descrição de uma vaga e gera automaticamente quatro materiais otimizados para candidatura: currículo adaptado, e-mail, carta de apresentação e mensagem para recrutador no LinkedIn — tudo alinhado às palavras-chave e ao perfil esperado pela empresa, aumentando as chances de passar por filtros ATS e chegar a uma entrevista.

### Propósito e contexto
Seção explicando que o projeto nasceu como estudo prático de **SDD (Software Design Document)** e **Prompt Engineering**, demonstrando como uma especificação bem escrita entregue a uma IA pode resultar em software funcional e bem estruturado. O sistema foi idealizado e especificado pelo autor com assistência de IA, sendo parte de um portfólio de desenvolvimento PHP. O repositório inclui o próprio SDD (`SDD-JobMatch-AI.md`) utilizado como base para a construção do projeto.

### Stack
- PHP puro (sem frameworks, roda com `php -S`)
- Bootstrap 5 via CDN
- Google Gemini API — gemini-1.5-flash (tier gratuito)

### Como rodar
```bash
# 1. Clonar o repositório
git clone https://github.com/seu-usuario/jobmatch-ai.git
cd jobmatch-ai

# 2. Configurar credenciais
cp .env.example .env
# Editar .env e inserir sua chave da API

# 3. Iniciar servidor local
php -S localhost:8080 -t public/

# 4. Acessar no navegador
http://localhost:8080
```

### Obter chave Gemini gratuitamente
Acessar [aistudio.google.com](https://aistudio.google.com), fazer login com conta Google, clicar em **Get API Key** e depois em **Create API key**. Não requer cartão de crédito.

---

## 10. Fora do Escopo

- Geração de PDF
- Autenticação ou multi-usuário
- Banco de dados
- Histórico de gerações anteriores
- Deploy em produção (apenas orientações no README)
