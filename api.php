<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>LinkedIn AI Post Generator</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-950 text-slate-100 p-4 md:p-8 max-w-3xl mx-auto font-sans">

  <h1 class="text-2xl font-bold mb-6 text-blue-400">أداة تحليل وكتابة بوستات لينكدإن</h1>

  <!-- 0. إعدادات المفاتيح (تُحفظ في متصفحك فقط) -->
  <div class="bg-slate-900 border border-slate-800 p-4 rounded-xl mb-4">
    <h2 class="font-bold mb-3 text-sm text-slate-300">🔑 مفاتيح الـ API (تُحفظ في متصفحك فقط)</h2>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
      <input id="apifyToken" type="password" placeholder="Apify API Token"
        class="p-2.5 rounded-lg bg-slate-800 border border-slate-700 text-sm focus:outline-none focus:border-blue-500">
      <input id="geminiKey" type="password" placeholder="Gemini API Key"
        class="p-2.5 rounded-lg bg-slate-800 border border-slate-700 text-sm focus:outline-none focus:border-blue-500">
    </div>
    <button onclick="saveKeys()" class="mt-3 bg-slate-700 hover:bg-slate-600 px-3 py-1.5 rounded-lg text-xs font-bold">
      حفظ المفاتيح
    </button>
    <span id="saveMsg" class="text-xs text-emerald-400 mr-2 hidden">تم الحفظ ✓</span>
  </div>

  <!-- 1. بياناتك (Context) -->
  <div class="bg-slate-900 border border-slate-800 p-4 rounded-xl mb-4">
    <h2 class="font-bold mb-2">1. نبذة عنك (Context)</h2>
    <textarea id="myContext" rows="2" class="w-full p-2.5 rounded-lg bg-slate-800 border border-slate-700 text-sm" 
      placeholder="مثال: محلل مالي ومطور أنظمة ERP، جمهوري طلاب وخريجين، أسلوبي عملي ومباشر..."></textarea>
  </div>

  <!-- 2. سحب وتحليل البروفايل -->
  <div class="bg-slate-900 border border-slate-800 p-4 rounded-xl mb-4">
    <h2 class="font-bold mb-2">2. لينك بروفايل الإنفلونسر</h2>
    <div class="flex gap-2">
      <input id="linkedinUrl" type="text" dir="ltr" class="flex-1 p-2.5 rounded-lg bg-slate-800 border border-slate-700 text-sm" 
        placeholder="https://www.linkedin.com/in/username/">
      <button onclick="analyzeProfile()" id="analyzeBtn" class="bg-blue-600 hover:bg-blue-500 px-4 py-2 rounded-lg font-bold text-sm whitespace-nowrap">
        سحب وتحليل
      </button>
    </div>
    <div id="insightsBox" class="mt-4 text-sm text-slate-300 whitespace-pre-line hidden bg-slate-950 p-4 rounded-lg border border-slate-800"></div>
  </div>

  <!-- 3. توليد البوست -->
  <div class="bg-slate-900 border border-slate-800 p-4 rounded-xl">
    <h2 class="font-bold mb-2">3. اكتب فكرة البوست الجديد</h2>
    <input id="postIdea" type="text" class="w-full p-2.5 rounded-lg bg-slate-800 border border-slate-700 text-sm mb-3" 
      placeholder="مثال: إزاي تبدأ في SAP FICO من الصفر؟">
    <button onclick="generatePost()" id="genBtn" class="bg-emerald-600 hover:bg-emerald-500 px-4 py-2 rounded-lg font-bold text-sm">
      اكتب البوست
    </button>
    <div id="resultBox" class="mt-4 text-sm text-emerald-200 whitespace-pre-line hidden bg-slate-950 p-4 rounded-lg border border-slate-800"></div>
  </div>

  <script>
    let savedInsights = "";

    // تحميل المفاتيح المحفوظة عند فتح الصفحة
    window.onload = () => {
      document.getElementById('apifyToken').value = localStorage.getItem('apify_token') || '';
      document.getElementById('geminiKey').value = localStorage.getItem('gemini_key') || '';
      document.getElementById('myContext').value = localStorage.getItem('my_context') || '';
    };

    function saveKeys() {
      localStorage.setItem('apify_token', document.getElementById('apifyToken').value.trim());
      localStorage.setItem('gemini_key', document.getElementById('geminiKey').value.trim());
      const msg = document.getElementById('saveMsg');
      msg.classList.remove('hidden');
      setTimeout(() => msg.classList.add('hidden'), 2000);
    }

    async function askGemini(prompt, apiKey) {
      const url = `https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=${apiKey}`;
      const res = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ contents: [{ parts: [{ text: prompt }] }] })
      });
      const data = await res.json();
      if (data.error) throw new Error(data.error.message);
      return data.candidates?.[0]?.content?.parts?.[0]?.text || "لم يتم استلام رد من Gemini";
    }

    async function analyzeProfile() {
      const apifyToken = document.getElementById('apifyToken').value.trim();
      const geminiKey = document.getElementById('geminiKey').value.trim();
      const linkedinUrl = document.getElementById('linkedinUrl').value.trim();
      const box = document.getElementById('insightsBox');

      if (!apifyToken || !geminiKey) return alert("دخل مفاتيح Apify و Gemini الأول!");
      if (!linkedinUrl) return alert("دخل لينك بروفايل لينكدإن!");

      box.classList.remove('hidden');
      box.innerText = "جاري سحب البوستات من Apify... (بتاخد حوالي 20-30 ثانية)";

      try {
        const apifyUrl = `https://api.apify.com/v2/acts/apimaestro~linkedin-profile-posts/run-sync-get-dataset-items?token=${apifyToken}`;
        const res = await fetch(apifyUrl, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ username: linkedinUrl, limit: 15 })
        });
        const posts = await res.json();

        let postsSummary = "";
        if (Array.isArray(posts)) {
          posts.forEach(p => {
            const text = p.text || "";
            const likes = p.stats?.total_reactions || 0;
            if (text) postsSummary += `بوست (تفاعل: ${likes}): ${text.slice(0, 300)}\n---\n`;
          });
        }

        if (!postsSummary) {
          box.innerText = "مقدرتش أسحب بوستات. اتأكد إن اللينك صح أو التوكن شغال.";
          return;
        }

        box.innerText = "تم سحب البوستات! جاري تحليل الأسلوب بـ Gemini...";
        const prompt = `حلل بوستات لينكدإن دي واستخرج في نقاط مختصرة:\n1. أقوى أنماط الـ Hooks المستخدمة.\n2. هيكل البوست وطوله.\n3. نوع الـ Call to Action اللي بيجيب أعلى تفاعل.\n\nالبوستات:\n${postsSummary}`;
        
        savedInsights = await askGemini(prompt, geminiKey);
        box.innerText = savedInsights;
      } catch (err) {
        box.innerText = "حصل خطأ: " + err.message;
      }
    }

    async function generatePost() {
      const geminiKey = document.getElementById('geminiKey').value.trim();
      const context = document.getElementById('myContext').value.trim();
      const idea = document.getElementById('postIdea').value.trim();
      const box = document.getElementById('resultBox');

      localStorage.setItem('my_context', context);
      if (!geminiKey) return alert("دخل مفتاح Gemini الأول!");
      if (!idea) return alert("اكتب فكرة البوست!");

      box.classList.remove('hidden');
      box.innerText = "جاري كتابة البوست...";

      try {
        const prompt = `أنت كاتب محتوى محترف على لينكدإن.\nبياناتي وأسلوبي: ${context}\nاستراتيجية الكتابة الناجحة اللي هنمشي عليها:\n${savedInsights}\n\nاكتبلي بوست لينكدإن احترافي بالعامية المصرية المهنية عن الفكرة دي: ${idea}`;
        const post = await askGemini(prompt, geminiKey);
        box.innerText = post;
      } catch (err) {
        box.innerText = "حصل خطأ: " + err.message;
      }
    }
  </script>
</body>
</html>
