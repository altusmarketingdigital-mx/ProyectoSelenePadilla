/**
 * Vercel Serverless Function: /api/mp-webhook
 * Recibe notificaciones automáticas (Webhooks) de Mercado Pago cuando un pago
 * cambia de estado (por ejemplo, de pendiente a aprobado).
 *
 * Variables de entorno en Vercel:
 *   - MERCADOPAGO_ACCESS_TOKEN: Access Token de Mercado Pago
 *   - SHIPPING_WEBHOOK_URL: (Opcional) Webhook de paquetería / notificación para despachar al aprobarse el pago
 *   - SHIPPING_API_KEY: (Opcional) Bearer token del webhook de paquetería
 */
export default async function handler(req, res) {
  if (req.method !== "POST" && req.method !== "GET") {
    res.setHeader("Allow", "POST, GET");
    return res.status(405).json({ ok: false, error: "Method not allowed" });
  }

  try {
    const body = typeof req.body === "string" ? JSON.parse(req.body || "{}") : (req.body || {});
    const topic = req.query?.topic || req.query?.type || body.type || body.topic;
    const paymentId = req.query?.["data.id"] || req.query?.id || body?.data?.id;

    // Responder 200 rápido a pruebas de verificación de Mercado Pago
    if (!paymentId || (topic && topic !== "payment")) {
      return res.status(200).json({ ok: true, ignored: true });
    }

    const accessToken = process.env.MERCADOPAGO_ACCESS_TOKEN;
    if (!accessToken) {
      return res.status(200).json({ ok: false, error: "MERCADOPAGO_ACCESS_TOKEN no configurado" });
    }

    // Consultar el pago real en la API de Mercado Pago para validar autenticidad y estado
    const payResp = await fetch(`https://api.mercadopago.com/v1/payments/${encodeURIComponent(paymentId)}`, {
      headers: { Authorization: `Bearer ${accessToken}` }
    });
    const payment = await payResp.json().catch(() => ({}));

    if (!payResp.ok) {
      return res.status(502).json({ ok: false, error: "No se pudo consultar el pago en Mercado Pago" });
    }

    // Si el pago está aprobado y hay webhook de paquetería/notificación, avisar automáticamente
    if (payment.status === "approved" && process.env.SHIPPING_WEBHOOK_URL) {
      const headers = { "Content-Type": "application/json" };
      if (process.env.SHIPPING_API_KEY) {
        headers["Authorization"] = `Bearer ${process.env.SHIPPING_API_KEY}`;
      }
      await fetch(process.env.SHIPPING_WEBHOOK_URL, {
        method: "POST",
        headers,
        body: JSON.stringify({
          event: "mercadopago.payment.approved",
          orderId: payment.external_reference || null,
          paymentId: payment.id,
          status: payment.status,
          amount: payment.transaction_amount,
          currency: payment.currency_id,
          payerEmail: payment.payer?.email || null,
          approvedAt: payment.date_approved || new Date().toISOString()
        })
      }).catch(() => {});
    }

    return res.status(200).json({
      ok: true,
      paymentId: payment.id,
      status: payment.status,
      orderId: payment.external_reference || null
    });
  } catch (err) {
    return res.status(500).json({ ok: false, error: "Error procesando webhook de Mercado Pago" });
  }
}
