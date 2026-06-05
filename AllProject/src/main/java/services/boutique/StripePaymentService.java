package services.boutique;

import entities.boutique.Commande;
import utils.AppConfig;
import com.stripe.Stripe;
import com.stripe.exception.StripeException;
import com.stripe.model.checkout.Session;
import com.stripe.param.checkout.SessionCreateParams;

public class StripePaymentService {

        private static final String DEFAULT_SUCCESS_URL = "https://example.com/stripe-success";
        private static final String DEFAULT_CANCEL_URL = "https://example.com/stripe-cancel";

        public StripePaymentService() {
                String secretKey = AppConfig.get("stripe.secret.key", "");
                if (secretKey.trim().isEmpty() || isPlaceholderKey(secretKey)) {
                        throw new IllegalStateException(
                                        "Cle Stripe manquante. Configure stripe.secret.key dans config.properties ou STRIPE_SECRET_KEY.");
                }
                if (!secretKey.startsWith("sk_test_") && !secretKey.startsWith("sk_live_")) {
                        throw new IllegalStateException(
                                        "Cle Stripe invalide. Utilisez une cle secrete Stripe qui commence par sk_test_ ou sk_live_.");
                }
                Stripe.apiKey = secretKey;
        }

        public Session createCheckoutSession(Commande commande) throws StripeException {
                long amountMinor = Math.round(commande.getMontantTTC() * 100.0f);
                if (amountMinor <= 0L) {
                        throw new IllegalArgumentException("Montant total invalide pour paiement Stripe.");
                }

                String currency = AppConfig.get("stripe.currency", "usd").toLowerCase();
                String successUrlBase = AppConfig.get("stripe.success.url", DEFAULT_SUCCESS_URL);
                String cancelUrl = AppConfig.get("stripe.cancel.url", DEFAULT_CANCEL_URL);
                String successUrl = successUrlBase.contains("?")
                                ? successUrlBase + "&session_id={CHECKOUT_SESSION_ID}"
                                : successUrlBase + "?session_id={CHECKOUT_SESSION_ID}";

                String ref = commande.getReference() == null || commande.getReference().trim().isEmpty()
                                ? "commande"
                                : commande.getReference();

                SessionCreateParams params = SessionCreateParams.builder()
                                .setMode(SessionCreateParams.Mode.PAYMENT)
                                .addPaymentMethodType(SessionCreateParams.PaymentMethodType.CARD)
                                .setSuccessUrl(successUrl)
                                .setCancelUrl(cancelUrl)
                                .putMetadata("commande_reference", ref)
                                .addLineItem(
                                                SessionCreateParams.LineItem.builder()
                                                                .setQuantity(1L)
                                                                .setPriceData(
                                                                                SessionCreateParams.LineItem.PriceData
                                                                                                .builder()
                                                                                                .setCurrency(currency)
                                                                                                .setUnitAmount(amountMinor)
                                                                                                .setProductData(
                                                                                                                SessionCreateParams.LineItem.PriceData.ProductData
                                                                                                                                .builder()
                                                                                                                                .setName("Commande "
                                                                                                                                                + ref)
                                                                                                                                .setDescription("Paiement commande TuniVoyage")
                                                                                                                                .build())
                                                                                                .build())
                                                                .build())
                                .build();

                return Session.create(params);
        }

        public boolean isPaymentPaid(String sessionId) throws StripeException {
                Session session = Session.retrieve(sessionId);
                return "paid".equalsIgnoreCase(session.getPaymentStatus());
        }

        private boolean isPlaceholderKey(String key) {
                String normalized = key.trim().toLowerCase();
                return normalized.contains("xxxxxxxx")
                                || normalized.contains("your_key")
                                || normalized.endsWith("********")
                                || normalized.equals("sk_test_")
                                || normalized.equals("sk_live_");
        }
}
