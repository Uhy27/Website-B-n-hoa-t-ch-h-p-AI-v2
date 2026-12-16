<?php
if (!defined('BLOOMORA_ADMIN_ENTRY')) {
    http_response_code(403);
    exit('Forbidden');
}
?>
  <!-- ADMIN TOAST CONTAINER -->
  <div id="adminToastContainer" class="fixed top-5 right-5 z-[90] flex flex-col items-end space-y-2 pointer-events-none"></div>

  <!-- JAVASCRIPT MASTER SPA CONTROLLER & MODULES -->
  <script src="js/admin_app.js?v=4.3"></script>
  <script src="js/admin_products.js?v=4.0"></script>
  <script src="js/admin_attributes.js?v=4.0"></script>
  <script src="js/admin_promotions.js?v=4.1"></script>
  <script src="js/admin_reviews.js?v=4.0"></script>
  <script src="js/admin_news.js?v=4.0"></script>
  <script src="js/admin_contacts.js?v=3.6"></script>
  <script src="js/admin_custom_orders.js?v=1.0"></script>
  <script src="js/admin_orders_v2.js?v=3.8"></script>
  <script src="js/admin_product_picker.js?v=3.7"></script>
</body>
</html>
