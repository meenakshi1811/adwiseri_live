{{-- Logged-in pages: if the browser restores this page from its Back/Forward memory (it can do so
     even when told not to cache), reload it from the server. After logout that request is
     redirected to the login page instead of showing the old logged-in page. --}}
@if(auth()->check() || auth('affiliates')->check())
<script>
  window.addEventListener('pageshow', function (event) {
    if (event.persisted) {
      window.location.reload();
    }
  });
</script>
@endif
