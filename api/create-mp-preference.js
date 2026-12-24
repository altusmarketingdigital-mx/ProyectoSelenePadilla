/**
 * Vercel Serverless Function: /api/create-mp-preference
 * Crea una preferencia de Checkout Pro en Mercado Pago (Mercado Libre México).
 * Variables de entorno requeridas en Vercel:
 *   - MERCADOPAGO_ACCESS_TOKEN: Access Token de producción (APP_USR-...) o prueba (TEST-...)
 *   - SITE_URL: (Opcional) URL base del sitio, por defecto https://selenepadilla.online
 */
export default async function handler(req, res) {
  if (req.method !== "POST") {
    res.setHeader("Allow", "POST");
    return res.status(405).json({ ok: false, error: "Method not allowed" });
  }

  try {
    const body = typeof req.body === "string" ? JSON.parse(req.body) : req.body || {};
    const { orderId, customer, items, totals } = body;

    if (!Array.isArray(items) || !items.length) {
      return res.status(400).json({ ok: false, error: "El carrito está vacío." });
    }

    const accessToken = process.env.MERCADOPAGO_ACCESS_TOKEN;
    if (!accessToken) {
      return res.status(200).json({
        ok: false,
        needsConfig: true,
        error: "Falta configurar MERCADOPAGO_ACCESS_TOKEN en las variables de entorno de Vercel."
      });
    }

    const siteUrl = (process.env.SITE_URL || "https://selenepadilla.online").replace(/\/$/, "");

    const mpItems = items.map(i => ({
      id: String(i.id),
      title: String(i.title),
      quantity: Number(i.qty) || 1,
      currency_id: "MXN",
      unit_price: Number(i.unitPrice)
    }));

    const shippingCost = Number(totals?.shippingCost) || 0;
    if (shippingCost > 0) {
      mpItems.push({
        id: "envio-nacional",
        title: "Envío nacional (Todo México)",
        quantity: 1,
        currency_id: "MXN",
        unit_price: shippingCost
      });
    }

    const preferencePayload = {
      items: mpItems,
      payer: {
        name: customer?.name || "",
        email: customer?.email || "",
        phone: { number: customer?.phone || "" },
        address: {
          zip_code: customer?.cp || "",
          street_name: customer?.street || ""
        }
      },
      external_reference: orderId || `SP-${Date.now()}`,
      notification_url: `${siteUrl}/api/mp-webhook`,
      back_urls: {
        success: `${siteUrl}/?pago=aprobado&folio=${encodeURIComponent(orderId || "")}`,
        pending: `${siteUrl}/?pago=pendiente&folio=${encodeURIComponent(orderId || "")}`,
        failure: `${siteUrl}/?pago=fallido&folio=${encodeURIComponent(orderId || "")}`
      },
      auto_return: "approved",
      statement_descriptor: "SELENE PADILLA"
    };

    const mpResp = await fetch("https://api.mercadopago.com/checkout/preferences", {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        Authorization: `Bearer ${accessToken}`
      },
      body: JSON.stringify(preferencePayload)
    });

    const mpData = await mpResp.json().catch(() => ({}));
    if (!mpResp.ok || !mpData.init_point) {
      return res.status(502).json({
        ok: false,
        error: "No se pudo iniciar el pago con Mercado Pago.",
        details: mpData
      });
    }

    return res.status(200).json({
      ok: true,
      preferenceId: mpData.id,
      init_point: mpData.init_point,
      sandbox_init_point: mpData.sandbox_init_point
    });
  } catch (err) {
    return res.status(500).json({ ok: false, error: "Error interno al conectar con Mercado Pago." });
  }
}
