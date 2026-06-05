package controllers.boutique;

import entities.boutique.Materiel;
import javafx.beans.property.IntegerProperty;
import javafx.beans.property.ObjectProperty;
import javafx.beans.property.SimpleIntegerProperty;
import javafx.beans.property.SimpleObjectProperty;
import javafx.collections.FXCollections;
import javafx.collections.ObservableList;

import java.util.ArrayList;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;

public class ClientCartController {

    public static class CartLine {
        private final ObjectProperty<Materiel> product = new SimpleObjectProperty<>();
        private final IntegerProperty quantity = new SimpleIntegerProperty(1);

        public CartLine(Materiel product, int quantity) {
            this.product.set(product);
            this.quantity.set(Math.max(1, quantity));
        }

        public Materiel getProduct() {
            return product.get();
        }

        public ObjectProperty<Materiel> productProperty() {
            return product;
        }

        public int getQuantity() {
            return quantity.get();
        }

        public IntegerProperty quantityProperty() {
            return quantity;
        }

        public void setQuantity(int quantity) {
            this.quantity.set(Math.max(1, quantity));
        }

        public double getSubTotal() {
            Materiel p = getProduct();
            if (p == null) {
                return 0;
            }
            return p.getPrix() * getQuantity();
        }
    }

    private static final ObservableList<CartLine> CART_LINES = FXCollections.observableArrayList();

    private ClientCartController() {
    }

    public static ObservableList<CartLine> getCartItems() {
        return CART_LINES;
    }

    public static void addToCart(Materiel product) {
        addToCart(product, 1);
    }

    public static void addToCart(Materiel product, int quantity) {
        if (product == null) {
            return;
        }

        int addQty = Math.max(1, quantity);
        CartLine existing = findByProductId(product.getIdMateriel());
        if (existing != null) {
            existing.setQuantity(existing.getQuantity() + addQty);
            refreshLine(existing);
        } else {
            CART_LINES.add(new CartLine(product, addQty));
        }
    }

    public static void updateQuantity(int idMateriel, int quantity) {
        CartLine line = findByProductId(idMateriel);
        if (line != null) {
            if (quantity <= 0) {
                CART_LINES.remove(line);
            } else {
                line.setQuantity(quantity);
                refreshLine(line);
            }
        }
    }

    public static void removeFromCart(Materiel product) {
        if (product == null) {
            return;
        }
        CartLine line = findByProductId(product.getIdMateriel());
        if (line != null) {
            CART_LINES.remove(line);
        }
    }

    public static void clearCart() {
        CART_LINES.clear();
    }

    public static double getTotalPrice() {
        double total = 0;
        for (CartLine line : CART_LINES) {
            total += line.getSubTotal();
        }
        return total;
    }

    public static int getTotalQuantity() {
        int total = 0;
        for (CartLine line : CART_LINES) {
            total += line.getQuantity();
        }
        return total;
    }

    public static List<CartLine> snapshot() {
        return new ArrayList<>(CART_LINES);
    }

    public static Map<Integer, CartLine> asMapByMaterielId() {
        Map<Integer, CartLine> map = new LinkedHashMap<>();
        for (CartLine line : CART_LINES) {
            if (line.getProduct() != null) {
                map.put(line.getProduct().getIdMateriel(), line);
            }
        }
        return map;
    }

    private static CartLine findByProductId(int idMateriel) {
        for (CartLine line : CART_LINES) {
            Materiel p = line.getProduct();
            if (p != null && p.getIdMateriel() == idMateriel) {
                return line;
            }
        }
        return null;
    }

    private static void refreshLine(CartLine line) {
        int index = CART_LINES.indexOf(line);
        if (index >= 0) {
            CART_LINES.set(index, line);
        }
    }
}
