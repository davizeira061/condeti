  </main>

  <footer class="footer mt-4 py-3 bg-light">
    <div class="container text-center small text-muted">
      © <?= date('Y') ?> Gestão de Demandas — Desenvolvido com PHP, MySQL e Bootstrap
    </div>
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  
  <!-- PWA Service Worker -->
  <script>
    if ('serviceWorker' in navigator) {
      window.addEventListener('load', function() {
        navigator.serviceWorker.register('/condeti/sw.js')
          .then(function(registration) {
            console.log('SW registered with scope: ', registration.scope);
          }, function(err) {
            console.log('SW registration failed: ', err);
          });
      });
    }
  </script>
  
  </body>
  </html>
