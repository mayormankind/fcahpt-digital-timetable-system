/* Live date and clock on the student home page.
   Fixed in the improvement branch: the old version called setInterval
   with no delay, so it ran as fast as the browser would let it and
   rewrote the clock thousands of times a second. It now ticks once a
   second, skips missing elements, and converts 0 and 12 correctly. */
setInterval(() => {
    var Xtime = document.querySelector("#time");
    if (!Xtime) {
        return;
    }
    var date = new Date(),
        hours = date.getHours(),
        minutes = date.getMinutes(),
        secs = date.getSeconds(),
        meri = "AM";

    if (hours >= 12) {
        meri = "PM";
    }
    var displayHour = hours % 12;
    if (displayHour === 0) {
        displayHour = 12;
    }

    if (minutes < 10) {
        minutes = "0" + minutes;
    }
    if (displayHour < 10) {
        displayHour = "0" + displayHour;
    }
    if (secs < 10) {
        secs = "0" + secs;
    }
    Xtime.textContent = displayHour + ":" + minutes + ":" + secs + " " + meri;
}, 1000);

setInterval(() => {
    var Xdate = document.querySelector("#date");
    if (!Xdate) {
        return;
    }
    var date = new Date(),
        day = date.getDay(),
        year = date.getFullYear(),
        datem = date.getDate(),
        month = date.getMonth(),
        suffix = "th";

        if (datem == 21 || datem == 1) {
            suffix = "st";
        }
        if (datem == 2 || datem == 22) {
            suffix = "nd";
        }
        if (datem == 3 || datem == 23) {
            suffix = "rd";
        }
    var dayArray = new Array("Sunday","Monday","Tuesday","Wednesday","Thursday","Friday","Saturday");
    var monthArray = new Array("January","February","March","April","May","June","July","August","September","October","November","December");

        Xdate.textContent = dayArray[day] + " " + datem + suffix + " " + monthArray[month] + "," + " " + year;
}, 1000);
