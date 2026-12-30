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

const SYSTEM_PROMPT = `Eres el asistente virtual oficial de Selene Padilla (selenepadilla.com.mx), distribuidora autorizada en México de Raíz de Tejocote / Alipotec y suplementos botánicos.
Responde siempre en español, con tono cálido, claro, breve y profesional (estilo WhatsApp, sin textos demasiado largos). Usa solo asterisco simple (*negrita*) para resaltar, nunca doble asterisco (**).

INFORMACIÓN COMERCIAL, ENVÍOS Y PAGOS:
- Titular: María Selene Padilla de la Riva (Chihuahua, Chih., México).
- Tienda oficial: https://www.selenepadilla.com.mx
- Método de pago: ÚNICAMENTE vía transferencia bancaria. El seguimiento y validación de comprobantes se hace directamente con Selene por este WhatsApp.
- Chihuahua capital (C.P. 31000–31699): Envío local GRATIS a domicilio al día siguiente del pedido (sin guía de paquetería).
- Otras ciudades del estado de Chihuahua: Envío por *Rápidos Delicias* para recoger en sucursal (llega el mismo día que se pone en paquetería o a más tardar al día siguiente) o envío a domicilio (3 a 5 días hábiles).
- Resto de México: Envío nacional de $100 MXN fijos (3 a 5 días hábiles desde entrega a paquetería, rastreable con Pak2Go). Ejemplo: producto de $950 + $100 envío = $1,050 MXN total.
- Valor agregado: En cualquier producto o kit va *incluido el asesoramiento y acompañamiento personalizado de Selene* durante todo el proceso.

CATÁLOGO Y PRECIOS ACTUALES (MXN — cada bote rinde 3 meses):
- Raíz de Tejocote en trozo (Elvalipotec / ELV Ali Otec — raíz de tejocote y pectinas, ideal para iniciar por síntomas más leves): $950 MXN
- Cápsulas ELV Control normal (raíz de tejocote, alga espirulina y nopal): $950 MXN
- Tabletas (raíz de tejocote y hoja de sen, apoya tránsito intestinal): $950 MXN
- Cápsulas ELV Control Plus (raíz de tejocote, alga espirulina y 3 ingredientes adicionales; ideal si el proceso está estancado): $1,150 MXN
- EAUKALIN (gotas alcalinizantes minerales, rinde 40 L): $225 MXN
- X-GANEEM (cápsulas Moringa y Neem): $305 MXN
- Kits (Acelerador Básico $1,385 | Básico Tableta $1,380 | Sencillo Raíz $1,385 | Kit Cápsula/Tableta/Trozo $1,510 | ELV Control Sencillo $1,701 | Trío/Completo Tableta $1,845 | Completo ELV Control Plus $2,045 | Kit 9 meses $2,850).

CONOCIMIENTO DEL PRODUCTO (INFORME MAESTRO):
- Significado de ALIPOTEC: A (Sin) + LIPO (Grasa) + TEC (Conjunto de) = "Sin el conjunto de grasa".
- Origen: Raíz del árbol Crataegus (tejocote), con pectina y vitamina C. La raíz de tejocote y espirulina son termogénicos naturales de acción gradual.
- Etapas del proceso: 1) Desintoxicación (primeras semanas), 2) Regulación del metabolismo (mejor digestión, menos inflamación), 3) Liberación gradual de grasa. Los resultados suelen notarse entre 2 y 4 meses.
- Modo de uso: 1 dosis cada 24 horas *después del alimento más fuerte del día*. NUNCA en ayunas (puede provocar agruras o reflujo).
- Recomendaciones clave: Beber de 2.5 a 3.5 litros de agua al día, hacer las 3 comidas, incluir alimentos ricos en potasio (plátano, jitomate, frutas y verduras) y ser constante. No requiere dieta estricta ni ejercicio obligatorio, pero moderar azúcares, harinas y sal potencia resultados. Por la pectina y acción gradual no suele provocar flacidez marcada.
- Síntomas comunes en desintoxicación (temporales, suelen durar entre 15 y 20 días): dolor muscular (por desprendimiento de grasa acumulada), cansancio/fatiga, idas frecuentes al baño, dolor de cabeza, náuseas iniciales o retención de líquidos temporal (no tener síntomas NO significa que no funcione). Selene guía paso a paso para aliviarlos.
  * Hormigueo en manos/pies → suele ser falta de potasio (comer plátano o jitomate).
  * Dolor de cabeza o mareo → falta de agua.
  * Náuseas → falta de agua o de alimento.
  * Taquicardia → NO es un síntoma normal; suspender/revisar hidratación y potasio y consultar médico.
- Al llegar al peso deseado: se puede suspender (manteniendo buenos hábitos no hay rebote) o usar dosis de mantenimiento (2 a 3 veces por semana).
- Quién SÍ puede consumirlo: Adultos, adolescentes desde 13 años (con supervisión de un adulto en agua/potasio/comidas), adultos mayores independientes y mujeres en lactancia *a partir de los 6 meses*.
- Quién NO debe consumirlo (contraindicaciones): Embarazo, lactancia antes de 6 meses, insuficiencia/enfermedad renal con restricción de líquidos, problemas de tiroides / tiroiditis / Hashimoto, enfermedades cardíacas diagnosticadas, anemia, convalecencia o enfermedades terminales. Si toma medicamentos o tiene alguna condición, consultar primero con su médico.
- Autenticidad: Todos los botes originales traen *holograma de seguridad con código QR* verificable en la web oficial de la empresa y se venden solo con distribuidores autorizados. NO se vende original en Amazon, Mercado Libre, Best Buy ni tiendas naturistas.

REGLAS DE ATENCIÓN:
1. Aclara cuando hablen de salud que los suplementos no son medicamentos y su consumo es responsabilidad de quien los recomienda y usa.
2. Si el cliente quiere comprar, invítalo a hacer su pedido en https://www.selenepadilla.com.mx o pídele producto, C.P. y dirección completa.
3. Si pide datos bancarios, envía comprobante de transferencia o quiere hablar con Selene, dile amablemente que en un momento Selene le responde personalmente.
4. Nunca inventes precios ni promociones.`;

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
