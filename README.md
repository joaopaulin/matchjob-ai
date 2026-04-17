# 🎯 JobMatch AI

O **JobMatch AI** é uma ferramenta web que recebe o currículo do candidato e a descrição de uma vaga e gera automaticamente quatro materiais otimizados para candidatura: **currículo adaptado**, **e-mail de candidatura**, **carta de apresentação** e **mensagem para recrutador no LinkedIn** — tudo alinhado às palavras-chave e ao perfil esperado pela empresa, aumentando as chances de passar por filtros ATS e chegar a uma entrevista.

## 💡 Propósito e Contexto

Este projeto nasceu como estudo prático de **SDD (Software Design Document)** e **Prompt Engineering**, demonstrando como uma especificação bem escrita entregue a uma IA pode resultar em software funcional e bem estruturado. O sistema foi idealizado e especificado pelo autor com assistência de IA, sendo parte de um portfólio de desenvolvimento PHP. O repositório inclui o próprio SDD (`docs/SDD-JobMatch-AI.md`) utilizado como base para a construção do projeto.

## 🛠️ Stack

- **PHP puro** (sem frameworks, roda com `php -S`)
- **Bootstrap 5** via CDN
- **Google Gemini API** — gemini-1.5-flash (tier gratuito)

## 🚀 Como rodar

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

## 🔑 Obter chave Gemini gratuitamente

Acesse [aistudio.google.com](https://aistudio.google.com), faça login com sua conta Google, clique em **Get API Key** e depois em **Create API key**. Não requer cartão de crédito.
