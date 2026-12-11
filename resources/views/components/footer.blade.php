<footer class="bg-white border-t border-gray-100 pt-12 md:pt-16 pb-10 md:pb-8">
    <div class="max-w-7xl mx-auto px-6 sm:px-8">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-x-8 gap-y-10 md:gap-12 mb-6 md:mb-10">
            <!-- Brand -->
            <div class="col-span-2 md:col-span-1">
                <a href="/" class="inline-flex items-center gap-2 mb-4 md:mb-6">
                    <div class="w-8 h-8 rounded-full flex items-center justify-center relative overflow-hidden">
                         <img src="{{ asset('images/logos/logo.png') }}" alt="Joudah Store">
                    </div>
                </a>
                <p class="text-gray-500 text-sm leading-relaxed max-w-sm">
                    Joudah Store menawarkan koleksi eksklusif parfum premium, yang dirancang khusus untuk individu yang elegan dan berkelas.
                </p>
            </div>

            <!-- Links Column 1 -->
            <div class="col-span-1">
                <h4 class="font-serif text-gray-900 mb-4 md:mb-6">Toko</h4>
                <ul class="space-y-3 md:space-y-4 text-sm text-gray-500">
                    <li><a href="{{ route('category.show', 'j-scent') }}" class="hover:text-amber-600 transition">Semua Parfum</a></li>
                    <li><a href="{{ route('category.show', 'bukhur') }}" class="hover:text-amber-600 transition">Bukhur Terbaik</a></li>
                    <li><a href="{{ url('/#catalog') }}" class="hover:text-amber-600 transition">Baru Datang</a></li>
                    <li><a href="{{ url('/#catalog') }}" class="hover:text-amber-600 transition">Set Eksklusif</a></li>
                </ul>
            </div>

            <!-- Links Column 2 -->
            <div class="col-span-1">
                <h4 class="font-serif text-gray-900 mb-4 md:mb-6">Dukungan</h4>
                <ul class="space-y-3 md:space-y-4 text-sm text-gray-500">
                    <li><a href="https://wa.me/087796715916?text=Halo kak, " class="hover:text-amber-600 transition">Hubungi Kami</a></li>
                    <li><a href="{{ route('shipping-policy') }}" class="hover:text-amber-600 transition">Kebijakan Pengiriman</a></li>
                    <li><a href="{{ route('returns-exchanges') }}" class="hover:text-amber-600 transition">Pengembalian & Tukar</a></li>
                    <li><a href="{{ route('faq') }}" class="hover:text-amber-600 transition">FAQ</a></li>
                </ul>
            </div>

            <!-- Social -->
            <div class="col-span-2 md:col-span-1 pt-6 border-t border-gray-100 md:pt-0 md:border-t-0">
                <h4 class="font-serif text-gray-900 mb-4 md:mb-6">Follow Us</h4>
                <div class="flex space-x-4">
                    <a href="https://www.instagram.com/joudah_official/" class="text-gray-400 hover:text-amber-600 transition">
                        <span class="sr-only">Instagram</span>
                        <i data-feather="instagram"></i>
                    </a>
                    <a href="https://www.linkedin.com/company/joudah-group/" class="text-gray-400 hover:text-amber-600 transition">
                        <span class="sr-only">Linkedin</span>
                        <i data-feather="linkedin"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</footer>
