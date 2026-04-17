<?php

header('Content-Type: application/json; charset=utf-8');

// ── Carregar dependências ───────────────────────────────────────────
require_once __DIR__ . '/lib/Env.php';
require_once __DIR__ . '/lib/GeminiClient.php';

// ── Carregar variáveis de ambiente ──────────────────────────────────
try {
    Env::load(__DIR__ . '/../.env');
} catch (RuntimeException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Configuração ausente: ' . $e->getMessage()]);
    exit;
}

$apiKey = getenv('GEMINI_API_KEY');
$model  = getenv('GEMINI_MODEL') ?: 'gemini-1.5-flash';

if (empty($apiKey)) {
    http_response_code(500);
    echo json_encode(['error' => 'GEMINI_API_KEY não configurada no .env']);
    exit;
}

// ── Validar método ──────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método não permitido. Use POST.']);
    exit;
}

// ── Ler e validar input ─────────────────────────────────────────────
$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!$data) {
    http_response_code(400);
    echo json_encode(['error' => 'JSON inválido no corpo da requisição.']);
    exit;
}

$curriculo = trim($data['curriculo'] ?? '');
$vaga      = trim($data['vaga'] ?? '');

if ($curriculo === '' || $vaga === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Os campos "curriculo" e "vaga" são obrigatórios.']);
    exit;
}

if (mb_strlen($curriculo) > 100000) {
    http_response_code(400);
    echo json_encode(['error' => 'O currículo excede o limite de 100.000 caracteres.']);
    exit;
}

if (mb_strlen($vaga) > 100000) {
    http_response_code(400);
    echo json_encode(['error' => 'A descrição da vaga excede o limite de 100.000 caracteres.']);
    exit;
}

// ── Montar prompt ───────────────────────────────────────────────────
$prompt = <<<PROMPT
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
{$curriculo}

---
DESCRIÇÃO DA VAGA:
{$vaga}
PROMPT;

// ── Chamar a IA ─────────────────────────────────────────────────────
try {
    $client   = new GeminiClient($apiKey, $model);
    $response = $client->generate($prompt);
} catch (RuntimeException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Erro ao chamar a IA: ' . $e->getMessage()]);
    exit;
}

// ── Processar resposta ──────────────────────────────────────────────
// Remover cercas de markdown (```json ... ```)
$cleaned = preg_replace('/^```(?:json)?\s*/i', '', $response);
$cleaned = preg_replace('/\s*```\s*$/i', '', $cleaned);
$cleaned = trim($cleaned);

$result = json_decode($cleaned, true);

if (!$result) {
    http_response_code(500);
    echo json_encode(['error' => 'A IA retornou uma resposta que não é JSON válido.']);
    exit;
}

// Validar que os 4 campos existem
$requiredFields = ['curriculo_adaptado', 'email', 'carta', 'linkedin'];
foreach ($requiredFields as $field) {
    if (!isset($result[$field])) {
        http_response_code(500);
        echo json_encode(['error' => "A IA não retornou o campo esperado: {$field}"]);
        exit;
    }
}

echo json_encode($result, JSON_UNESCAPED_UNICODE);
