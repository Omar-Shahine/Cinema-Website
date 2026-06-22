document.addEventListener('DOMContentLoaded', function(){
  
  function ensureSeatsElem(btn) {
    let e = btn.parentElement.querySelector('.seats-remaining');
    if (!e) {
      e = document.createElement('div');
      e.className = 'seats-remaining';
      
      btn.parentElement.appendChild(e);
    }
    return e;
  }

  async function fetchSeats(movieName) {
    try {
      const params = new URLSearchParams();
      params.set('movie_name', movieName);
      const res = await fetch('/train/book.php?' + params.toString());
      return await res.json();
    } catch (e) {
      return { ok: false, error: 'Network error' };
    }
  }

  document.querySelectorAll('.book-btn').forEach(function(btn){
    const movieElem = document.querySelector('h1');
    const movieName = movieElem ? movieElem.textContent.trim() : '';
    const seatsEl = ensureSeatsElem(btn);

    if (!movieName) {
      seatsEl.textContent = 'Movie name not found';
      return;
    }

    
    fetchSeats(movieName).then(data => {
      if (data && data.ok) {
        seatsEl.textContent = 'Seats remaining: ' + data.seats;
        if (data.seats <= 0) {
          btn.disabled = true;
          btn.textContent = 'Sold Out';
        }
      } else {
        seatsEl.textContent = 'Seats: unknown';
      }
    });

    btn.addEventListener('click', async function(){
      const movieElem = document.querySelector('h1');
      const movieName = movieElem ? movieElem.textContent.trim() : '';
      if(!movieName){ alert('Movie name not found'); return; }

      let email = prompt('Enter your email to confirm booking (leave blank if logged in):');
      const form = new FormData();
      form.append('movie_name', movieName);
      if(email) form.append('email', email);

      try{
        const res = await fetch('/train/book.php', { method: 'POST', body: form });
        const data = await res.json();
        if(data.ok){
          alert('Booked: ' + data.movie);
          btn.disabled = true;
          btn.textContent = 'Booked';
          if (typeof data.seats !== 'undefined' && data.seats !== null) {
            seatsEl.textContent = 'Seats remaining: ' + data.seats;
            if (data.seats <= 0) {
              btn.disabled = true;
              btn.textContent = 'Sold Out';
            }
          }
        } else {
          alert('Booking failed: ' + data.error);
        }
      } catch(err){
        alert('Error contacting server');
      }
    });
  });
});
