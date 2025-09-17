<x-mail::message>
# 🧪 Teste de Email via Queue

Este é um email de teste para verificar se o sistema de filas está funcionando corretamente.

## 📋 Detalhes do Teste

- **Aplicação**: {{ config('app.name') }}
- **Data/Hora**: {{ now()->format('d/m/Y H:i:s') }}
- **Driver de Queue**: {{ config('queue.default') }}
- **Driver de Email**: {{ config('mail.default') }}

## ✅ Status

Se você está recebendo este email, significa que:

1. ✅ O container de fila está funcionando
2. ✅ A aplicação consegue processar jobs
3. ✅ O envio de email está configurado corretamente
4. ✅ A integração com Mailtrap está funcionando

## 🔧 Informações Técnicas

- **Timestamp**: {{ now()->toISOString() }}
- **Environment**: {{ config('app.env') }}

---

**Este é um email automático de teste. Não é necessário responder.**

Obrigado,<br>
{{ config('app.name') }}
</x-mail::message>