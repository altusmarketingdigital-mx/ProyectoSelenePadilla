/**
 * Vercel Serverless Function: /api/create-shipment
 * Recibe los datos validados del pedido desde "Tu Carrito" y los envía
 * automáticamente a la plataforma de paquetería configurada (Skydropx, Envia.com,
 * Envíoclick, Make/Zapier, etc.) mediante variables de entorno en Vercel:
 *   - SHIPPING_WEBHOOK_URL: URL del webhook o endpoint de creación de guía/orden
 *   - SHIPPING_API_KEY: (Opcional) Bearer token / API key de la paquetería
 */
export default async function handler(req, res) {
  if (req.method !== "POST") {
    res.setHeader("Allow", "POST");
    return res.status(405).json({ ok: false, error: "Method not allowed" });
  }

  try {
    const body = typeof req.body === "string" ? JSON.parse(req.body) : req.body || {};
    const { customer, items, shipping, totals } = body;

    if (!customer?.name || !customer?.phone || !customer?.email || !customer?.cp || !customer?.street || !customer?.colony || !customer?.cityState) {
      return res.status(400).json({ ok: false, error: "Faltan datos obligatorios de envío." });
    }
    if (!Array.isArray(items) || !items.length) {
      return res.status(400).json({ ok: false, error: "El carrito está vacío." });
    }

    const prefix = shipping?.isLocal ? "SP-LOC" : "SP-NAC";
    const orderId = `${prefix}-${Date.now().toString(36).toUpperCase()}`;

    // En Chihuahua capital (entrega local) no se genera guía de paquetería
    if (shipping?.isLocal) {
      return res.status(200).json({
        ok: true,
        orderId,
        mode: "local",
        shipmentStatus: "Entrega local programada (sin guía de paquetería)",
        trackingNumber: null
      });
    }

    // Envío nacional: reenviar a la API / Webhook de paquetería si está configurado
    const webhookUrl = process.env.SHIPPING_WEBHOOK_URL;
    const apiKey = process.env.SHIPPING_API_KEY;

    if (webhookUrl) {
      const headers = { "Content-Type": "application/json" };
      if (apiKey) headers["Authorization"] = `Bearer ${apiKey}`;

      const upstream = await fetch(webhookUrl, {
        method: "POST",
        headers,
        body: JSON.stringify({
          orderId,
          source: "selenepadilla.online",
          createdAt: new Date().toISOString(),
          customer,
          shipping,
          items,
          totals
        })
      });

      const upstreamData = await upstream.json().catch(() => ({}));
      if (!upstream.ok) {
        return res.status(502).json({
          ok: false,
          orderId,
          error: "No se pudo registrar la guía en la paquetería. Intenta de nuevo o confirma por WhatsApp.",
          details: upstreamData
        });
      }

      return res.status(200).json({
        ok: true,
        orderId,
        mode: "national_webhook",
        shipmentStatus: "Guía enviada automáticamente a paquetería",
        trackingNumber: upstreamData.trackingNumber || upstreamData.tracking_number || null
      });
    }

    // Si aún no se configura SHIPPING_WEBHOOK_URL en Vercel, devolver confirmación limpia
    return res.status(200).json({
      ok: true,
      orderId,
      mode: "national_pending_webhook",
      shipmentStatus: "Orden registrada (lista para generar guía al configurar SHIPPING_WEBHOOK_URL en Vercel)",
      trackingNumber: null
    });
  } catch (err) {
    return res.status(500).json({ ok: false, error: "Error interno procesando el envío." });
  }
}
