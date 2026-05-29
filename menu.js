let slideIndex = 0;
let slides, dots;
let slideInterval;

// Initial call to show slides
showSlides(); 

// Function to show slides
function showSlides() {
    slides = document.querySelectorAll(".slide");
    dots = document.querySelectorAll(".dot");

    // Remove 'active' class from all slides and dots
    slides.forEach(slide => slide.classList.remove("active"));
    dots.forEach(dot => dot.classList.remove("active"));

    // Increment the slideIndex for automatic navigation
    slideIndex++;
    
    // If the index exceeds the number of slides, reset to the first one
    if (slideIndex > slides.length) { slideIndex = 1; }

    // Add 'active' class to the current slide and dot
    slides[slideIndex - 1].classList.add("active");
    dots[slideIndex - 1].classList.add("active");

    // Reset the automatic slideshow every 5 seconds
    clearTimeout(slideInterval);
    slideInterval = setTimeout(showSlides, 5000); // Change image every 5 seconds
}

// Function for manual control to go to a specific slide
function currentSlide(n) {
    slideIndex = n;
    showSlides();
}

// Function to change slides manually via Next and Previous buttons
function plusSlides(n) {
    slideIndex += n; // Move slideIndex forward or backward
    if (slideIndex > slides.length) { slideIndex = 1; }
    if (slideIndex < 1) { slideIndex = slides.length; }
    showSlides();  // Call the function to display the updated slide
}

// Ensure next and previous buttons work without skipping
document.querySelector('.next').addEventListener('click', function() {
    plusSlides(0); // Move to next slide
});

document.querySelector('.prev').addEventListener('click', function() {
    plusSlides(-2); // Move to previous slide
});
let subMenu = document.getElementById("subMenu");

        function toggleMenu() {
            subMenu.classList.toggle("open-menu");
        }