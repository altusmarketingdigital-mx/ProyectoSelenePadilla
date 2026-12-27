import crypto from "crypto";

/**
 * Vercel Serverless Function: /api/create-shipment
 * Envía los pedidos nacionales directamente a Pak2go usando el formato de
 * webhook compatible con WooCommerce (`order.created`), conservando la entrega
 * local en Chihuahua capital (C.P. 31000–31699) sin generar guía.
 *
 * Variables de entorno en Vercel:
 *   - PAK2GO_WEBHOOK_URL: URL del webhook de Pak2go (https://epak.pak2go.com/webhooks/woocommerce_order?token=...)
 *   - PAK2GO_WEBHOOK_SECRET: (Opcional) Secreto del webhook de WooCommerce para firmar X-WC-Webhook-Signature (HMAC-SHA256 base64)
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

    const numericId = Math.floor(Date.now() / 1000);
    const prefix = shipping?.isLocal ? "SP-LOC" : "SP-NAC";
    const orderId = `${prefix}-${numericId.toString(36).toUpperCase()}`;

    // Chihuahua capital (C.P. 31000–31699): entrega local sin guía de Pak2go
    if (shipping?.isLocal) {
      return res.status(200).json({
        ok: true,
        orderId,
        mode: "local",
        shipmentStatus: "Entrega local programada en Chihuahua capital (sin guía de paquetería)",
        trackingNumber: null
      });
    }

    const webhookUrl = process.env.PAK2GO_WEBHOOK_URL || process.env.SHIPPING_WEBHOOK_URL;
    if (!webhookUrl) {
      return res.status(200).json({
        ok: true,
        orderId,
        mode: "pak2go_pending_config",
        shipmentStatus: "Orden registrada (falta configurar PAK2GO_WEBHOOK_URL en Vercel)",
        trackingNumber: null
      });
    }

    // Separar nombre/apellido y ciudad/estado para el formato estándar de WooCommerce
    const nameParts = customer.name.trim().split(/\s+/);
    const firstName = nameParts[0] || customer.name;
    const lastName = nameParts.slice(1).join(" ") || ".";
    const cityStateParts = customer.cityState.split(",").map(s => s.trim());
    const city = cityStateParts[0] || customer.cityState;
    const state = cityStateParts[1] || "";

    const addressObj = {
      first_name: firstName,
      last_name: lastName,
      company: "",
      address_1: customer.street,
      address_2: `Col. ${customer.colony}${customer.notes ? ` · Ref: ${customer.notes}` : ""}`,
      city,
      state,
      postcode: customer.cp,
      country: "MX",
      email: customer.email,
      phone: customer.phone
    };

    const subtotal = Number(totals?.subtotal || 0);
    const shippingCost = Number(totals?.shippingCost || 0);
    const total = Number(totals?.total || subtotal + shippingCost);

    // Payload compatible con WooCommerce order.created para Pak2go
    const wcOrderPayload = {
      id: numericId,
      number: orderId,
      status: "on-hold",
      currency: "MXN",
      date_created: new Date().toISOString(),
      total: total.toFixed(2),
      shipping_total: shippingCost.toFixed(2),
      payment_method: "bacs",
      payment_method_title: "Transferencia bancaria",
      customer_note: customer.notes || "",
      billing: addressObj,
      shipping: {
        first_name: addressObj.first_name,
        last_name: addressObj.last_name,
        company: "",
        address_1: addressObj.address_1,
        address_2: addressObj.address_2,
        city: addressObj.city,
        state: addressObj.state,
        postcode: addressObj.postcode,
        country: "MX",
        phone: addressObj.phone
      },
      line_items: items.map(i => ({
        id: Number(i.id) || 0,
        name: String(i.title),
        product_id: Number(i.id) || 0,
        quantity: Number(i.qty) || 1,
        subtotal: Number(i.lineTotal || 0).toFixed(2),
        total: Number(i.lineTotal || 0).toFixed(2),
        price: Number(i.unitPrice || 0)
      })),
      shipping_lines: [
        {
          method_title: shipping?.zone || "Envío nacional (Todo México)",
          method_id: "flat_rate",
          total: shippingCost.toFixed(2)
        }
      ]
    };

    const rawBody = JSON.stringify(wcOrderPayload);
    const headers = {
      "Content-Type": "application/json",
      "X-WC-Webhook-Source": "https://selenepadilla.online/",
      "X-WC-Webhook-Topic": "order.created",
      "X-WC-Webhook-Resource": "order",
      "X-WC-Webhook-Event": "created",
      "X-WC-Webhook-ID": "5"
    };

    const webhookSecret = process.env.PAK2GO_WEBHOOK_SECRET;
    if (webhookSecret) {
      headers["X-WC-Webhook-Signature"] = crypto
        .createHmac("sha256", webhookSecret)
        .update(rawBody, "utf8")
        .digest("base64");
    }

    const upstream = await fetch(webhookUrl, {
      method: "POST",
      headers,
      body: rawBody
    });

    const upstreamText = await upstream.text().catch(() => "");
    if (!upstream.ok) {
      return res.status(502).json({
        ok: false,
        orderId,
        error: "Pak2go no pudo registrar la orden. Confirma tu pedido por WhatsApp.",
        details: upstreamText.slice(0, 300)
      });
    }

    return res.status(200).json({
      ok: true,
      orderId,
      mode: "pak2go",
      shipmentStatus: "Orden enviada automáticamente a Pak2go (lista en tu panel)",
      trackingNumber: null
    });
  } catch (err) {
    return res.status(500).json({ ok: false, error: "Error interno procesando el envío con Pak2go." });
  }
}
