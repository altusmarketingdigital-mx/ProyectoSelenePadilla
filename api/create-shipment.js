/**
 * Vercel Serverless Function: /api/create-shipment
 * Registra los pedidos nacionales directamente en Pak2Go API v2
 * (POST https://api.pak2go.com/api/v2/integration/shipments), dejando la orden
 * lista en el panel de Pak2Go sin descontar saldo hasta que Selene confirme
 * la transferencia bancaria por WhatsApp y genere la guía.
 *
 * Variables de entorno en Vercel:
 *   - PAK2GO_API_KEY: Llave API de Pak2Go (requerida para envíos nacionales)
 *   - PAK2GO_BASE_URL: (Opcional) Por defecto https://api.pak2go.com
 *   - ORIGIN_ADDRESS1, ORIGIN_ADDRESS2, ORIGIN_ZIP: (Opcionales) Domicilio remitente en Chihuahua
 */
export default async function handler(req, res) {
  if (req.method !== "POST") {
    res.setHeader("Allow", "POST");
    return res.status(405).json({ ok: false, error: "Method not allowed" });
  }

  try {
    const body = typeof req.body === "string" ? JSON.parse(req.body) : req.body || {};
    const { customer, items, shipping } = body;

    if (!customer?.name || !customer?.phone || !customer?.email || !customer?.cp || !customer?.street || !customer?.colony || !customer?.cityState) {
      return res.status(400).json({ ok: false, error: "Faltan datos obligatorios de envío." });
    }
    if (!Array.isArray(items) || !items.length) {
      return res.status(400).json({ ok: false, error: "El carrito está vacío." });
    }

    const prefix = shipping?.isLocal ? "SP-LOC" : "SP-NAC";
    const orderId = `${prefix}-${Date.now().toString(36).toUpperCase()}`;

    // Chihuahua capital (C.P. 31000–31699): entrega local sin generar orden en Pak2Go
    if (shipping?.isLocal) {
      return res.status(200).json({
        ok: true,
        orderId,
        mode: "local",
        shipmentStatus: "Entrega local programada en Chihuahua capital (sin guía de paquetería)",
        shipmentId: null
      });
    }

    const apiKey = process.env.PAK2GO_API_KEY;
    if (!apiKey) {
      return res.status(200).json({
        ok: true,
        orderId,
        mode: "pak2go_pending_config",
        shipmentStatus: "Orden registrada (falta configurar PAK2GO_API_KEY en Vercel)",
        shipmentId: null
      });
    }

    const baseUrl = (process.env.PAK2GO_BASE_URL || "https://api.pak2go.com").replace(/\/$/, "");
    const cityStateParts = customer.cityState.split(",").map(s => s.trim());
    const destCity = cityStateParts[0] || customer.cityState;
    const destProvince = cityStateParts[1] || destCity;
    const cleanPhone = String(customer.phone).replace(/\D/g, "").slice(-10) || "6142417446";
    const totalQty = items.reduce((acc, i) => acc + (Number(i.qty) || 1), 0);
    const contentsSummary = items.map(i => `${i.qty}x ${i.title}`).join(", ").slice(0, 120);

    const pak2goPayload = {
      address_from: {
        name: process.env.ORIGIN_NAME || "María Selene Padilla de la Riva",
        company: "Selene Padilla",
        address1: process.env.ORIGIN_ADDRESS1 || "Centro",
        address2: process.env.ORIGIN_ADDRESS2 || "Centro",
        city: process.env.ORIGIN_CITY || "Chihuahua",
        province: process.env.ORIGIN_PROVINCE || "Chihuahua",
        zip: process.env.ORIGIN_ZIP || "31000",
        country: "MX",
        phone: process.env.ORIGIN_PHONE || "6142417446",
        email: process.env.ORIGIN_EMAIL || "selenepadillacuu@gmail.com"
      },
      address_to: {
        name: customer.name.trim(),
        company: "-",
        address1: customer.street.trim(),
        address2: customer.colony.trim(),
        city: destCity,
        province: destProvince,
        zip: String(customer.cp).replace(/\D/g, "").slice(0, 5),
        country: "MX",
        phone: cleanPhone,
        email: customer.email.trim(),
        reference: (customer.notes || "").trim(),
        deliver_type: "address"
      },
      parcels: [
        {
          contents: contentsSummary || "Suplementos botánicos",
          type_of: "box",
          length: 18,
          width: 14,
          height: 12,
          weight: Math.max(1, Math.min(5, Math.ceil(totalQty * 0.5))),
          distance_unit: "CM",
          mass_unit: "KG"
        }
      ],
      reference_number: orderId
    };

    const upstream = await fetch(`${baseUrl}/api/v2/integration/shipments`, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        Accept: "application/json",
        Authorization: `Bearer ${apiKey}`
      },
      body: JSON.stringify(pak2goPayload)
    });

    const data = await upstream.json().catch(() => ({}));
    if (!upstream.ok) {
      return res.status(502).json({
        ok: false,
        orderId,
        error: "Pak2Go no pudo registrar el envío. Confirma tu pedido por WhatsApp.",
        details: data
      });
    }

    const shipmentId = data?.data?.id || data?.id || null;
    return res.status(200).json({
      ok: true,
      orderId,
      mode: "pak2go_v2",
      shipmentId,
      shipmentStatus: "Orden registrada automáticamente en Pak2Go (lista en tu panel)"
    });
  } catch (err) {
    return res.status(500).json({ ok: false, error: "Error interno procesando el envío con Pak2Go." });
  }
}
