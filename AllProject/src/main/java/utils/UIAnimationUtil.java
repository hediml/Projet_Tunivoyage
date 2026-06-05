package utils;

import javafx.animation.FadeTransition;
import javafx.animation.ScaleTransition;
import javafx.animation.TranslateTransition;
import javafx.scene.Node;
import javafx.scene.Parent;
import javafx.scene.control.Button;
import javafx.scene.control.TextInputControl;
import javafx.scene.effect.DropShadow;
import javafx.scene.paint.Color;
import javafx.util.Duration;

public final class UIAnimationUtil {

    private static final String BTN_INIT_KEY = "tv_btn_anim";
    private static final String FIELD_INIT_KEY = "tv_field_anim";
    private static final String CARD_INIT_KEY = "tv_card_anim";

    private UIAnimationUtil() {
    }

    public static void applyGlobalAnimations(Parent root) {
        if (root == null) {
            return;
        }
        applyButtonHoverAnimations(root);
        applyInputFocusAnimations(root);
        applyCardHoverAnimations(root);
    }

    public static void playPageEntrance(Node node) {
        if (node == null) {
            return;
        }

        node.setOpacity(0);
        node.setTranslateY(14);

        FadeTransition fade = new FadeTransition(Duration.millis(260), node);
        fade.setFromValue(0);
        fade.setToValue(1);

        TranslateTransition slide = new TranslateTransition(Duration.millis(260), node);
        slide.setFromY(14);
        slide.setToY(0);

        fade.play();
        slide.play();
    }

    private static void applyButtonHoverAnimations(Parent root) {
        for (Node node : root.lookupAll(".button")) {
            if (!(node instanceof Button) || node.getProperties().containsKey(BTN_INIT_KEY)) {
                continue;
            }

            node.getProperties().put(BTN_INIT_KEY, Boolean.TRUE);
            DropShadow shadow = new DropShadow(10, Color.rgb(44, 62, 80, 0.18));

            node.setOnMouseEntered(event -> {
                ScaleTransition st = new ScaleTransition(Duration.millis(140), node);
                st.setToX(1.04);
                st.setToY(1.04);
                st.play();
                node.setEffect(shadow);
            });

            node.setOnMouseExited(event -> {
                ScaleTransition st = new ScaleTransition(Duration.millis(140), node);
                st.setToX(1.0);
                st.setToY(1.0);
                st.play();
                node.setEffect(null);
            });
        }
    }

    private static void applyInputFocusAnimations(Parent root) {
        for (Node node : root.lookupAll(".text-field, .password-field, .text-area")) {
            if (!(node instanceof TextInputControl) || node.getProperties().containsKey(FIELD_INIT_KEY)) {
                continue;
            }

            node.getProperties().put(FIELD_INIT_KEY, Boolean.TRUE);
            DropShadow focusShadow = new DropShadow(8, Color.rgb(45, 95, 63, 0.24));

            node.focusedProperty().addListener((obs, oldValue, focused) -> {
                ScaleTransition st = new ScaleTransition(Duration.millis(120), node);
                st.setToX(focused ? 1.01 : 1.0);
                st.setToY(focused ? 1.01 : 1.0);
                st.play();
                node.setEffect(focused ? focusShadow : null);
            });
        }
    }

    private static void applyCardHoverAnimations(Parent root) {
        for (Node node : root.lookupAll(
                ".product-card, .summary-card, .form-card, .checkout-line, .detail-info-card, .detail-image-card")) {
            if (node.getProperties().containsKey(CARD_INIT_KEY)) {
                continue;
            }

            node.getProperties().put(CARD_INIT_KEY, Boolean.TRUE);

            node.setOnMouseEntered(event -> {
                ScaleTransition st = new ScaleTransition(Duration.millis(180), node);
                st.setToX(1.01);
                st.setToY(1.01);
                st.play();
            });

            node.setOnMouseExited(event -> {
                ScaleTransition st = new ScaleTransition(Duration.millis(180), node);
                st.setToX(1.0);
                st.setToY(1.0);
                st.play();
            });
        }
    }
}
