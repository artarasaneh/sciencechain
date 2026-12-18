    <style>
        .scoped-media-picker .fixed { position: fixed; }
        .scoped-media-picker .absolute { position: absolute; }
        .scoped-media-picker .relative { position: relative; }
        .scoped-media-picker .inset-0 { inset: 0; }
        .scoped-media-picker .z-\[9999\] { z-index: 9999; }
        .scoped-media-picker .flex { display: flex; }
        .scoped-media-picker .flex-1 { flex: 1 1 0%; }
        .scoped-media-picker .flex-col { flex-direction: column; }
        .scoped-media-picker .items-center { align-items: center; }
        .scoped-media-picker .justify-center { justify-content: center; }
        .scoped-media-picker .justify-between { justify-content: space-between; }
        .scoped-media-picker .gap-1 { gap: 4px; }
        .scoped-media-picker .gap-2 { gap: 8px; }
        .scoped-media-picker .p-4 { padding: 16px; }
        .scoped-media-picker .p-5 { padding: 20px; }
        .scoped-media-picker .px-3 { padding-left: 12px; padding-right: 12px; }
        .scoped-media-picker .px-4 { padding-left: 16px; padding-right: 16px; }
        .scoped-media-picker .px-5 { padding-left: 20px; padding-right: 20px; }
        .scoped-media-picker .py-1\.5 { padding-top: 6px; padding-bottom: 6px; }
        .scoped-media-picker .py-2 { padding-top: 8px; padding-bottom: 8px; }
        .scoped-media-picker .py-3 { padding-top: 12px; padding-bottom: 12px; }
        .scoped-media-picker .py-10 { padding-top: 40px; padding-bottom: 40px; }
        .scoped-media-picker .pt-3 { padding-top: 12px; }
        .scoped-media-picker .mb-4 { margin-bottom: 16px; }
        .scoped-media-picker .mt-1 { margin-top: 4px; }
        .scoped-media-picker .mt-2 { margin-top: 8px; }
        .scoped-media-picker .mt-4 { margin-top: 16px; }
        .scoped-media-picker .w-full { width: 100%; }
        .scoped-media-picker .w-4 { width: 16px; }
        .scoped-media-picker .w-5 { width: 20px; }
        .scoped-media-picker .h-full { height: 100%; }
        .scoped-media-picker .h-4 { height: 16px; }
        .scoped-media-picker .h-5 { height: 20px; }
        .scoped-media-picker .h-40 { height: 160px; }
        .scoped-media-picker .max-w-3xl { max-width: 768px; }
        .scoped-media-picker .max-h-\[85vh\] { max-height: 85vh; }
        .scoped-media-picker .aspect-square { aspect-ratio: 1 / 1; }
        .scoped-media-picker .overflow-hidden { overflow: hidden; }
        .scoped-media-picker .overflow-y-auto { overflow-y: auto; }
        .scoped-media-picker .rounded-lg { border-radius: 8px; }
        .scoped-media-picker .rounded-xl { border-radius: 12px; }
        .scoped-media-picker .rounded-full { border-radius: 9999px; }
        .scoped-media-picker .border { border: 1px solid #e5e7eb; }
        .scoped-media-picker .border-2 { border-width: 2px; border-style: solid; }
        .scoped-media-picker .border-b { border-bottom-width: 1px; border-bottom-style: solid; }
        .scoped-media-picker .border-t { border-top-width: 1px; border-top-style: solid; }
        .scoped-media-picker .border-dashed { border-style: dashed; }
        .scoped-media-picker .border-gray-100 { border-color: #f3f4f6; }
        .scoped-media-picker .border-gray-200 { border-color: #e5e7eb; }
        .scoped-media-picker .border-blue-500 { border-color: #3b82f6; }
        .scoped-media-picker .hover\:border-blue-400:hover { border-color: #60a5fa; }
        .scoped-media-picker .ring-2.ring-blue-200 { box-shadow: 0 0 0 2px #bfdbfe; }
        .scoped-media-picker .bg-white { background-color: #ffffff; }
        .scoped-media-picker .bg-black\/50 { background-color: rgba(0, 0, 0, .5); }
        .scoped-media-picker .bg-blue-50 { background-color: #eff6ff; }
        .scoped-media-picker .bg-blue-500 { background-color: #3b82f6; }
        .scoped-media-picker .bg-blue-600 { background-color: #2563eb; }
        .scoped-media-picker .hover\:bg-blue-700:hover { background-color: #1d4ed8; }
        .scoped-media-picker .hover\:bg-gray-50:hover { background-color: #f9fafb; }
        .scoped-media-picker .text-white { color: #ffffff; }
        .scoped-media-picker .text-gray-400 { color: #9ca3af; }
        .scoped-media-picker .hover\:text-gray-600:hover { color: #4b5563; }
        .scoped-media-picker .text-gray-500 { color: #6b7280; }
        .scoped-media-picker .text-gray-800 { color: #1f2937; }
        .scoped-media-picker .text-blue-600 { color: #2563eb; }
        .scoped-media-picker .hover\:text-blue-800:hover { color: #1e40af; }
        .scoped-media-picker .text-blue-700 { color: #1d4ed8; }
        .scoped-media-picker .text-red-500 { color: #ef4444; }
        .scoped-media-picker .text-sm { font-size: 14px; line-height: 20px; }
        .scoped-media-picker .text-xs { font-size: 12px; line-height: 16px; }
        .scoped-media-picker .text-\[10px\] { font-size: 10px; }
        .scoped-media-picker .font-medium { font-weight: 500; }
        .scoped-media-picker .font-semibold { font-weight: 600; }
        .scoped-media-picker .text-center { text-align: center; }
        .scoped-media-picker .cursor-pointer { cursor: pointer; }
        .scoped-media-picker .pointer-events-none { pointer-events: none; }
        .scoped-media-picker .opacity-60 { opacity: .6; }
        .scoped-media-picker .disabled\:opacity-40:disabled { opacity: .4; }
        .scoped-media-picker .disabled\:opacity-50:disabled { opacity: .5; }
        .scoped-media-picker .disabled\:cursor-not-allowed:disabled { cursor: not-allowed; }
        .scoped-media-picker .shadow-xl { box-shadow: 0 20px 25px -5px rgba(0,0,0,.1), 0 8px 10px -6px rgba(0,0,0,.1); }
        .scoped-media-picker .transition { transition: all .15s ease; }
        .scoped-media-picker .hidden { display: none; }
        .scoped-media-picker .grid { display: grid; }
        .scoped-media-picker .grid-cols-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        @media (min-width: 640px) { .scoped-media-picker .sm\:grid-cols-4 { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
        @media (min-width: 768px) { .scoped-media-picker .md\:grid-cols-6 { grid-template-columns: repeat(6, minmax(0, 1fr)); } }
        .scoped-media-picker .object-cover { object-fit: cover; }
        .scoped-media-picker .top-1 { top: 4px; }
        .scoped-media-picker .right-1 { right: 4px; }
        .scoped-media-picker .focus\:outline-none:focus { outline: none; }
        .scoped-media-picker .focus\:ring-2.focus\:ring-blue-500:focus { box-shadow: 0 0 0 2px #3b82f6; }
        .scoped-media-picker button { background: none; border: none; cursor: pointer; font-family: inherit; }
        .scoped-media-picker input, .scoped-media-picker label { font-family: inherit; color: #1f2937; }
        .scoped-media-picker * { box-sizing: border-box; }
    </style>
