window.jakartaDate = (date = new Date()) =>
    new Intl.DateTimeFormat('en-CA', {
        timeZone: 'Asia/Jakarta',
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
    }).format(date);

window.todayJakarta = () => window.jakartaDate();
