# برومبتات لقطات NextStore

> الملف ده مكمّل لـ `producer-brief.md`. البريف فيه السكريبت والكلام، وهنا البرومبتات الجاهزة لكل لقطة AI.
> - البرومبتات مكتوبة بشكل عام يشتغل على أي أداة صور (Midjourney / Gemini / Flux...) وأي أداة فيديو (Kling / Veo / Runway / Hailuo...). ظبطها على أدواتك براحتك.
> - **S1، S2...** = لقطة شاشة حقيقية من البرنامج هتتبعتلك (القايمة في البريف، قسم 7). ما تولّدهاش.
> - أي كلام عربي يتحط في المونتاج.

---

## 1. الشخصيات والمكان

اعملهم الأول وابعتهم للموافقة قبل أي فيديو. بعد الموافقة، استخدمهم كمرجع (Reference / Character ID) في كل اللقطات عشان الوشوش والمكان يفضلوا ثابتين.

**المحل (سوبر ماركت)** ← `shop`
```
Photorealistic interior of a modern, clean neighborhood supermarket in Cairo, bright white LED ceiling lights, white tiled floor, neat metal shelves fully stocked with colorful packaged products arranged by category, a clean wooden checkout counter with a modern POS touchscreen computer, a receipt printer and a barcode scanner, wide-angle, professional commercial photography, vertical 9:16, no people, no text, no logos.
```

**المحل (نسخة عطارة)** ← `shop_attara`
```
Photorealistic interior of a modern, clean Egyptian spice and herbs shop (attara) in Cairo, bright warm LED lights, rows of identical glass jars with spices and dried herbs neatly arranged on dark wooden shelves, clean marble checkout counter with a modern POS touchscreen computer, receipt printer and barcode scanner, wide-angle, professional commercial photography, vertical 9:16, no people, no text, no logos.
```

**صاحب المحل** ← `owner`
```
Photorealistic portrait of a confident Egyptian businessman around 45 years old, short neat black hair with some grey, trimmed moustache and short beard, wearing a clean navy polo shirt, standing next to the checkout counter of [shop], bright clean lighting, realistic skin texture, vertical 9:16, no text, no logos.
```

**الكاشير** ← `cashier`
```
Photorealistic portrait of a young Egyptian man around 22 years old, short neat hair, wearing a dark green staff polo shirt, standing behind the checkout counter of [shop] next to the POS touchscreen, bright clean lighting, realistic skin texture, vertical 9:16, no text, no logos.
```

**الزبونة** ← `customer`
```
Photorealistic Egyptian woman around 35 years old, wearing a beige hijab and smart casual clothes, holding a shopping basket full of groceries, standing in an aisle of [shop], bright clean lighting, realistic, vertical 9:16, no text, no logos.
```

**الطيار** ← `rider`
```
Photorealistic young Egyptian delivery rider around 25 years old, plain dark jacket, plain delivery backpack with no logo, helmet in hand, standing at the entrance of [shop], daylight, realistic, vertical 9:16, no text, no logos.
```

**صبيان الجرد** ← `team`
```
Photorealistic group of three young Egyptian shop workers wearing dark green staff polo shirts, each holding a smartphone, standing between the shelves of [shop], bright clean lighting, realistic, vertical 9:16, no text, no logos.
```

---

## 2. اللقطات لكل فيديو

**الصيغة:** الصورة (أول فريم) ← الحركة. كل لقطة 5 ثواني، وحركة واحدة في اللقطة.

### فيديو 1: "الصنف اللي اتمسح"
| # | الصورة | الحركة |
|---|--------|--------|
| 1 | `[cashier]`, close-up of his hands on the POS keyboard at the checkout counter, bright lighting. | His fingers type slowly on the keyboard, then pause. Slight handheld shake. |
| 2 | `[customer]` hands cash to `[cashier]` across the checkout counter of `[shop]`. | She hands the banknotes, he puts them in the cash drawer, she picks up her bags and walks away. |
| 3 | **S2** | — |
| 4 | `[cashier]` behind the counter, looking left and right nervously, one hand near his trouser pocket. | He looks around nervously, then slips folded banknotes into his pocket. Slow. |
| 5 | `[owner]` at a desk in a clean modern back office, looking at a computer screen, door closed behind him. | He suddenly looks up at the screen, surprised, leans closer. A flashing light reflects on his face. |
| 6 | **S1** | — |

### فيديو 2: "سؤال لصحاب المحلات"
مفيش لقطات AI: نص متحرك على خلفية سودا + **S1**.

### فيديو 3: "كسبت كام؟"
| # | الصورة | الحركة |
|---|--------|--------|
| 1 | `[owner]` standing at the entrance of `[shop]`, facing the camera, daytime street behind him. | He talks to the camera, then stops, looks down and thinks in silence. Handheld. |
| 2 | **S6** (والأرقام فوقها في المونتاج) | — |

### فيديو 4: "الكهربا قطعت"
| # | الصورة | الحركة |
|---|--------|--------|
| 1 | `[cashier]` scanning many grocery items for `[customer]` at the checkout, counter full of products. | He scans items quickly, then all the lights suddenly go out and the shop becomes dark. He puts his hands on his head. |
| 2 | (نفس الصورة) | The lights come back on, he sits down and stares at the computer screen, worried. |
| 3 | **S11** | — |
| 4 | `[customer]` at the counter, close-up. | She smiles with relief and nods. |

### فيديو 5: "الدرج ناقص"
| # | الصورة | الحركة |
|---|--------|--------|
| 1 | Close-up of `[owner]`'s hands counting Egyptian banknotes on the checkout counter. | He counts slowly, stops, and recounts. Frustrated. |
| 2 | `[owner]` facing three cashiers in green polo shirts behind the counter. | Each cashier shakes his head and raises his hands as if saying "not me". |
| 3 | **S4** ← **S5** | — |

### فيديو 6: "اختبار الكاشير"
| # | الصورة | الحركة |
|---|--------|--------|
| 1 | `[owner]` close to the camera inside `[shop]`, cashier blurred in the background. | He leans to the camera and whispers, glancing back at the cashier. |
| 2 | `[owner]` at a desk in a back office, door closed. | He sits relaxed, then his screen flashes twice and he leans forward. |
| 3 | **S1** ← **S3** | — |
| 4 | `[owner]` walking toward `[cashier]` at the counter. | He walks calmly and puts a hand on the counter, about to talk. |

### فيديو 7: "الجرد اللي بيقفل المحل يومين"
| # | الصورة | الحركة |
|---|--------|--------|
| 1 | Closed metal shutter of a shop with a blank paper sign taped on it, quiet street in the morning. | Slow push-in toward the sign. (الكلام "مغلق للجرد" في المونتاج) |
| 2 | `[team]` spread between the shelves of `[shop]`, each pointing a phone at products. | They scan products with their phones, moving along the shelves. |
| 3 | **S7** ← **S8** | — |
| 4 | `[cashier]` serving `[customer]` while `[team]` counts in the background. | Normal selling continues at the counter while the workers count behind. |
| 5 | **S9** | — |

### فيديو 8: "إنت في البيت والمحل شغال"
| # | الصورة | الحركة |
|---|--------|--------|
| 1 | `[owner]` at a family lunch table at home, wife and two kids, warm daylight. | He glances at his phone and smiles, then puts it down and continues eating. |
| 2 | **S10** | — |

### فيديو 9: "الطيار رجع ومعاه كام؟"
| # | الصورة | الحركة |
|---|--------|--------|
| 1 | `[rider]` walking into `[shop]` toward the counter where `[owner]` stands. | He walks in and shrugs while answering. |
| 2 | **S12** | — |
| 3 | A woman at home holding her phone, sofa in the background, warm light. | She reads a message, smiles and types a quick reply. |
| 4 | **S13** | — |

---

## 3. لو اللقطة مش مظبوطة
- **المكان طالع ريفي أو قديم:** ضيف `modern, clean, bright, Cairo city` وشيل small/old.
- **شكل AI لامع زيادة:** ضيف `realistic skin texture, natural light, shot on iPhone`.
- **الوش بيتغير في الفيديو:** قصّر الحركة أو خلّي اللقطة من بعيد.
- **كلام مضروب في الصورة:** ضيف `no text, no signs` وغطّيه في المونتاج.
