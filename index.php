<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Homepage | FJA Apartment</title>
    <link rel="icon" type="image/png" href="src/fja.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://unpkg.com/swiper/swiper-bundle.min.css" />
    <script src="https://unpkg.com/swiper/swiper-bundle.min.js"></script>
    <style>
        .swiper-button-next,
        .swiper-button-prev {
            color: #22c55e; /* Green color for navigation buttons */
        }

        .swiper-pagination-bullet {
            background-color: #22c55e; /* Green color for pagination indicators */
        }

        .swiper-pagination-bullet-active {
            background-color: #16a34a; /* Darker green for active pagination indicator */
        }
    </style>
</head>

<body class="bg-white-100">

    <!-- Header Section -->
    <header class="bg-white shadow-md border-b-4 border-green-500 sticky top-0 z-50">
        <div class="container mx-auto px-6 max-w-screen-xl">
            <div class="flex justify-between items-center py-4">
                
                <!-- Left Logo -->
                <div>
                    <img src="src/fja.png" alt="FJA Apartment Logo" class="h-auto w-[7.5rem]">
                </div>

                <!-- Right Navigation -->
                <nav>
                    <ul class="flex space-x-6">
                        <li><a href="index.php" class="text-lg text-gray-700 hover:text-green-500"><b>Home</b></a></li>
                        <li><a href="check-availability.php" class="text-lg text-gray-700 hover:text-green-500">Units</a></li>
                        <!-- <li><a href="#" class="text-lg text-gray-700 hover:text-green-500">Inquiries</a></li> -->
                        <li><a href="#FAQs" class="text-lg text-gray-700 hover:text-green-500">FAQs</a></li>
                        <li><a href="#About" class="text-lg text-gray-700 hover:text-green-500">About</a></li>
                        <li class="border-l border-gray-300 pl-6">
                            <a href="login.php" class="bg-green-500 text-lg text-white py-2 px-4 rounded hover:bg-green-600">Login</a>
                        </li>
                    </ul>
                </nav>
            </div>
        </div>
    </header>

    <!-- Carousel Section without container -->
    <section class="w-full py-6">
        <div class="swiper mySwiper rounded-lg overflow-hidden shadow-lg h-[500px]">
            <div class="swiper-wrapper">
                <!-- Slide 1 -->
                <div class="swiper-slide">
                    <img src="src/pic3.jpg" alt="Slide 1" class="w-full h-full object-cover">
                </div>
                <!-- Slide 2 -->
                <div class="swiper-slide">
                    <img src="src/pic2.jpg" alt="Slide 2" class="w-full h-full object-cover">
                </div>
                <!-- Slide 3 -->
                <div class="swiper-slide">
                    <img src="src/pic4.jpg" alt="Slide 3" class="w-full h-full object-cover">
                </div>
            </div>
            <!-- Add Pagination -->
            <div class="swiper-pagination"></div>
            <!-- Add Navigation Arrows -->
            <div class="swiper-button-next"></div>
            <div class="swiper-button-prev"></div>
        </div>
    </section>

    <!-- Lorem Ipsum Section -->
    <section id="About" class="bg-gray-100 py-12">
        <div class="container mx-auto px-6 max-w-screen-xl">
            <div class="flex flex-col md:flex-row items-center">
                <!-- Left Text -->
                <div class="md:w-1/2 mb-6 md:mb-0">
                    <!-- <h2 class="text-3xl font-bold text-gray-800 mb-4">Inquiries</h2> -->
                                    <p class="text-gray-600 text-lg">
    Introducing <strong>FJA Apartment</strong>, located in the heart of Bulacan. Our modern and comfortable apartment units offer a perfect blend of convenience and tranquility, making it an ideal home for you. With easy access to essential amenities and a welcoming community, FJA Apartment is your gateway to an exceptional living experience.
    <a href="check-availability.php" class="text-green-500 hover:text-green-700">Click here</a> to check availability and book your unit today.
</p>

                </div>

                <!-- Right Image -->
                <div class="md:w-1/2" style="margin-left: 5px">
                    <img src="src/pic1.jpg" alt="Lorem Ipsum Image" class="rounded-lg shadow-lg w-full h-auto object-cover">
                </div>
            </div>
        </div>
    </section>

    <!-- FAQ Section -->
    <section id="FAQs" class="bg-white py-12">
        <div class="container mx-auto px-6 max-w-screen-xl">
            <h2 class="text-3xl font-bold text-gray-800 text-center mb-10">Frequently Asked Questions</h2>

            <div class="space-y-4">
                <!-- FAQ 1 -->
                <div class="border-b border-gray-200">
                    <button class="flex justify-between w-full p-4 text-lg font-semibold text-gray-800 hover:text-green-500 focus:outline-none">
                        What is the check-in process like?
                        <svg class="w-6 h-6 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                        </svg>
                    </button>
                    <div class="p-4 hidden">
                        <p class="text-gray-600">
                            The check-in process is streamlined and easy. Once you book your apartment, you will receive an email with the details.
                        </p>
                    </div>
                </div>

                <!-- FAQ 2 -->
                <div class="border-b border-gray-200">
                    <button class="flex justify-between w-full p-4 text-lg font-semibold text-gray-800 hover:text-green-500 focus:outline-none">
                        How do I make a payment?
                        <svg class="w-6 h-6 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                        </svg>
                    </button>
                    <div class="p-4 hidden">
                        <p class="text-gray-600">
                            You can make payments online using our secure payment gateway, accessible via your account dashboard.
                        </p>
                    </div>
                </div>

                <!-- FAQ 3 -->
                <div class="border-b border-gray-200">
                    <button class="flex justify-between w-full p-4 text-lg font-semibold text-gray-800 hover:text-green-500 focus:outline-none">
                        Can I cancel my booking?
                        <svg class="w-6 h-6 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                        </svg>
                    </button>
                    <div class="p-4 hidden">
                        <p class="text-gray-600">
                            Yes, you can cancel your booking, but certain terms and conditions apply. Please review our cancellation policy for details.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- About Section -->
    <section class="bg-gray-100 py-12">
        <div class="container mx-auto px-6 max-w-screen-xl">
            <!--  -->

                <!-- Google Map Embed -->
                <div class="mt-8">
                    <h3 class="text-xl font-semibold text-gray-800 mb-4">Where we're located</h3>
                    <div class="w-full h-96">
                        <iframe 
                            src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3854.8723499884736!2d120.89050717493107!3d14.94420348558391!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x33965551f54597f7%3A0x28b8116395a9ead7!2sFJA%20Pavilion%20Venue!5e0!3m2!1sen!2sph!4v1726304011226!5m2!1sen!2sph" 
                            width="100%" 
                            height="100%" 
                            style="border:0;" 
                            allowfullscreen="" 
                            loading="lazy" 
                            referrerpolicy="no-referrer-when-downgrade">
                        </iframe>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <footer class="bg-white text-gray-800 py-8 border-t-4 border-green-500">
        <div class="container mx-auto px-6 max-w-screen-xl">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                
                <!-- Column 1: FJA Logo and About -->
                <div>
                    <img src="src/fja.png" alt="FJA Apartment Logo" class="h-auto w-32 mb-4">
                    <p>Experience premier living in the heart of the city with FJA Apartment. Our commitment is to provide comfortable and affordable homes with top-notch facilities.</p>
                </div>

                <!-- Column 2: Quick Links -->
                <div>
                    <h3 class="text-xl font-bold mb-4">Quick Links</h3>
                    <ul class="list-none space-y-2">
                        <li><a href="#" class="hover:text-green-500">Home</a></li>
                        <li><a href="#" class="hover:text-green-500">Features</a></li>
                        <li><a href="#" class="hover:text-green-500">Inquiries</a></li>
                        <li><a href="#" class="hover:text-green-500">FAQs</a></li>
                        <li><a href="#" class="hover:text-green-500">About Us</a></li>
                    </ul>
                </div>

                <!-- Column 3: Services -->
                <div>
                    <h3 class="text-xl font-bold mb-4">Services</h3>
                    <ul class="list-none space-y-2">
                        <li><a href="#" class="hover:text-green-500">Online Booking</a></li>
                        <li><a href="#" class="hover:text-green-500">24/7 Support</a></li>
                        <li><a href="#" class="hover:text-green-500">Online Payment</a></li>
                        <li><a href="#" class="hover:text-green-500">Maintenance Requests</a></li>
                    </ul>
                </div>

                <!-- Column 4: Contact Us -->
                <div>
                    <h3 class="text-xl font-bold mb-4">Contact Us</h3>
                    <ul class="list-none space-y-2">
                        <li><i class="fas fa-map-marker-alt"></i> SM City North EDSA, Quezon City</li>
                        <li><i class="fas fa-phone"></i> Phone: 0917 123 4567</li>
                        <li><i class="fas fa-envelope"></i> Email: contact@fja-apartments.ph</li>
                        <li><i class="fas fa-clock"></i> Office Hours: Mon to Fri (9AM - 5PM)</li>
                    </ul>
                </div>
            </div>
            
            <!-- Bottom Bar -->
            <div class="border-t border-gray-300 mt-8 pt-6 text-center">
                <p>&copy; 2024 FJA Apartment. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script>
        // Initialize Swiper
        const swiper = new Swiper('.mySwiper', {
            loop: true, // Enable infinite scrolling
            pagination: {
                el: '.swiper-pagination',
                clickable: true,
            },
            navigation: {
                nextEl: '.swiper-button-next',
                prevEl: '.swiper-button-prev',
            },
            autoplay: {
                delay: 3000, // Automatic sliding
                disableOnInteraction: false,
            },
        });

        // FAQ accordion functionality
        const buttons = document.querySelectorAll("button");
        buttons.forEach(button => {
            button.addEventListener("click", () => {
                const answer = button.nextElementSibling;
                answer.classList.toggle("hidden");
            });
        });
    </script>

</body>

</html>
