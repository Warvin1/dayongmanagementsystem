// Kini ang Supabase connection configuration para sa web app.
// URL: ang address sa Supabase project.
window.SUPABASE_URL = "https://ncnujzshygfubvtrqfaq.supabase.co";
// Publishable key: public API key; dili kini secret password.
window.SUPABASE_PUBLISHABLE_KEY = "sb_publishable_EBe8GI94YLhDTkwtvOjPdw_I4nNR2qP";
// Client: ang global Supabase connection nga gigamit sa app.js.
window.supabaseClient = supabase.createClient(window.SUPABASE_URL, window.SUPABASE_PUBLISHABLE_KEY);
