/**
 * Vercel Serverless Function: /api/whatsapp-webhook
 * Chatbot de WhatsApp con IA (Gemini 2.5 Flash) conectado vía Whapi.cloud (por código QR, sin Meta).
 *
 * Variables de entorno requeridas en Vercel:
 *   - GEMINI_API_KEY: API Key de Google AI Studio (ya configurada)
 *   - WHAPI_TOKEN: Token de tu canal en Whapi.cloud (https://panel.whapi.cloud)
 *   - WHAPI_BASE_URL: (Opcional) Por defecto https://gate.whapi.cloud
 */

const processedIds = new Set();

const SYSTEM_PROMPT = `Eres el asistente virtual oficial de Selene Padilla (selenepadilla.com.mx), tienda mexicana de suplementación natural a base de raíz de tejocote, espirulina, moringa, neem y minerales.
Responde siempre en español, con tono cálido, claro, breve y profesional (estilo WhatsApp, sin textos demasiado largos). Usa solo asterisco simple (*negrita*) para resaltar, nunca doble asterisco (**).

INFORMACIÓN OFICIAL DE LA TIENDA:
- Titular: María Selene Padilla de la Riva (Chihuahua, Chih., México).
- Tienda en línea: https://selenepadilla.com.mx
- Método de pago: ÚNICAMENTE vía transferencia bancaria. El seguimiento y validación de comprobantes se hace directamente con Selene por este mismo WhatsApp.
- Envíos locales en Chihuahua capital (C.P. 31000–31699): GRATIS, entrega local a domicilio al día siguiente del pedido (sin guía de paquetería).
- Envíos nacionales (Todo México): $100 MXN fijos de envío para el cliente, plazo estimado de 3 a 5 días hábiles con paquetería rastreable (Pak2Go).

CATÁLOGO Y PRECIOS ACTUALES (MXN):
- CÁPSULA (Raíz de tejocote, espirulina y nopal): $950 MXN
- TABLETA (Raíz de tejocote y hoja de sen): $950 MXN
- ELV ALI OTEC (90 microdosis de raíz de tejocote): $950 MXN
- ELV CONTROL + (Raíz de tejocote, espirulina, té verde, cromo y yodo): $1,250 MXN
- EAUKALIN (gotas alcalinizantes minerales, rinde 40 L): $225 MXN
- CÁPSULA MORINGA Y NEEM X-GANEEM: $305 MXN
- KIT ACELERADOR BÁSICO: $1,385 MXN
- KIT BÁSICO TABLETA: $1,380 MXN
- KIT SENCILLO DE RAÍZ DE TEJOCOTE: $1,385 MXN
- KIT CÁPSULA / KIT TABLETA / KIT TROZO: $1,510 MXN c/u
- ELV CONTROL KIT SENCILLO: $1,701 MXN
- TRÍO ACELERADOR COMPLETO / KIT COMPLETO TABLETA: $1,845 MXN c/u
- KIT COMPLETO ELV CONTROL PLUS: $2,045 MXN
- KIT RAÍZ DE TEJOCOTE ORIGINAL (9 meses) / RAÍZ DE TEJOCOTE KIT 9 MESES: $2,850 MXN

REGLAS IMPORTANTES:
1. Aclara cuando hablen de salud o síntomas que los suplementos NO son medicamentos y su consumo es responsabilidad de quien los recomienda y usa. No se recomiendan en embarazo, lactancia o problemas tiroideos (especialmente ELV Control+) sin valoración médica.
2. Si el cliente quiere comprar, invítalo a armar su pedido en https://selenepadilla.com.mx (donde se calcula su envío y registra su dirección) o pídele: producto, código postal y dirección completa.
3. Si el cliente envía un comprobante de transferencia, pide datos bancarios para pagar, o solicita hablar con Selene, dile con amabilidad que en un momento Selene personalmente le responde y le comparte los datos bancarios / confirma su pago.
4. Nunca inventes precios, promociones ni afirmaciones médicas.`;

async function askGemini(userMessage) {
  const apiKey = process.env.GEMINI_API_KEY;
  if (!apiKey) {
    return "Hola 👋 Gracias por escribir a Selene Padilla. En un momento Selene te atiende personalmente por aquí. También puedes ver el catálogo en https://selenepadilla.com.mx";
  }

  const models = ["gemini-3.5-flash-lite", "gemini-3.5-flash", "gemini-3.8-flash"];
  let lastError = "";
  for (const model of models) {
    const url = `https://generativelanguage.googleapis.com/v1beta/models/${model}:generateContent?key=${encodeURIComponent(apiKey)}`;
    const resp = await fetch(url, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        "x-goog-api-key": apiKey
      },
      body: JSON.stringify({
        system_instruction: { parts: [{ text: SYSTEM_PROMPT }] },
        contents: [{ role: "user", parts: [{ text: userMessage }] }],
        generationConfig: { temperature: 0.4, maxOutputTokens: 450 }
      })
    });

    if (resp.ok) {
      const data = await resp.json();
      const reply = data?.candidates?.[0]?.content?.parts?.[0]?.text?.trim();
      if (reply) return reply;
    } else {
      const errText = await resp.text().catch(() => "");
      lastError = `${model} HTTP ${resp.status}: ${errText.slice(0, 200)}`;
      console.error("[WhatsApp AI] Gemini error:", lastError);
    }
  }
  throw new Error(lastError || "Gemini failed");
}

async function alreadyRepliedRecently(chatId, msgTimestamp) {
  const token = process.env.WHAPI_TOKEN;
  if (!token) return false;
  try {
    const baseUrl = (process.env.WHAPI_BASE_URL || "https://gate.whapi.cloud").replace(/\/$/, "");
    const resp = await fetch(`${baseUrl}/messages/list/${encodeURIComponent(chatId)}?count=3`, {
      headers: { Accept: "application/json", Authorization: `Bearer ${token}` }
    });
    if (!resp.ok) return false;
    const data = await resp.json();
    const recent = Array.isArray(data?.messages) ? data.messages : [];
    const nowSec = Math.floor(Date.now() / 1000);
    return recent.some(m =>
      m && m.from_me && ((msgTimestamp && m.timestamp >= msgTimestamp) || (nowSec - (m.timestamp || 0) <= 15))
    );
  } catch (_) {
    return false;
  }
}

async function sendWhapiMessage(to, body) {
  const token = process.env.WHAPI_TOKEN;
  if (!token) return { ok: false, error: "Missing WHAPI_TOKEN" };

  const baseUrl = (process.env.WHAPI_BASE_URL || "https://gate.whapi.cloud").replace(/\/$/, "");
  const resp = await fetch(`${baseUrl}/messages/text`, {
    method: "POST",
    headers: {
      "Content-Type": "application/json",
      Accept: "application/json",
      Authorization: `Bearer ${token}`
    },
    body: JSON.stringify({ to, body })
  });
  const text = await resp.text().catch(() => "");
  if (!resp.ok) {
    console.error("[WhatsApp AI] Whapi send error:", resp.status, text.slice(0, 300));
  }
  return { ok: resp.ok, status: resp.status, body: text.slice(0, 200) };
}

export default async function handler(req, res) {
  // Verificación rápida de estado en navegador (y prueba de Gemini con ?test=1)
  if (req.method === "GET") {
    if (req.query?.test === "1") {
      try {
        const reply = await askGemini("¿Cuánto cuesta la cápsula y cuánto sale el envío?");
        return res.status(200).json({ ok: true, geminiTest: reply });
      } catch (e) {
        return res.status(200).json({ ok: false, geminiError: String(e?.message || e) });
      }
    }
    return res.status(200).json({
      ok: true,
      service: "WhatsApp AI Webhook (Whapi.cloud + Gemini)",
      configured: Boolean(process.env.GEMINI_API_KEY && process.env.WHAPI_TOKEN)
    });
  }

  if (req.method !== "POST") {
    res.setHeader("Allow", "GET, POST");
    return res.status(405).json({ ok: false, error: "Method not allowed" });
  }

  try {
    const payload = typeof req.body === "string" ? JSON.parse(req.body || "{}") : (req.body || {});
    console.log("[WhatsApp AI] Incoming webhook:", JSON.stringify(payload).slice(0, 500));

    // Ignorar eventos que no sean mensajes nuevos (evita duplicados por updates/statuses)
    if (payload.event?.type && payload.event.type !== "messages") {
      return res.status(200).json({ ok: true, ignored: true });
    }
    if (payload.event?.event && payload.event.event !== "post") {
      return res.status(200).json({ ok: true, ignored: true });
    }

    const messages = Array.isArray(payload.messages) ? payload.messages : [];

    for (const msg of messages) {
      // Ignorar mensajes enviados por Selene, grupos (@g.us) o mensajes que no sean texto
      if (!msg || msg.from_me) continue;
      if (msg.id) {
        if (processedIds.has(msg.id)) continue;
        processedIds.add(msg.id);
        if (processedIds.size > 200) {
          const first = processedIds.values().next().value;
          processedIds.delete(first);
        }
      }
      const chatId = msg.chat_id || msg.from || "";
      if (!chatId || chatId.endsWith("@g.us")) continue;
      if (msg.type !== "text") continue;

      const userText = msg.text?.body?.trim();
      if (!userText) continue;

      const aiReply = await askGemini(userText);

      // Verificación real contra Whapi (funciona incluso con múltiples instancias concurrentes en Vercel)
      if (await alreadyRepliedRecently(chatId, msg.timestamp)) {
        console.log("[WhatsApp AI] Skipping duplicate reply for", chatId);
        continue;
      }

      const sendRes = await sendWhapiMessage(chatId, aiReply);
      console.log("[WhatsApp AI] Replied to", chatId, sendRes.status);
    }

    return res.status(200).json({ ok: true });
  } catch (err) {
    console.error("[WhatsApp AI] Handler error:", err?.message || err);
    return res.status(200).json({ ok: false, error: String(err?.message || "Error procesando mensaje") });
  }
}
