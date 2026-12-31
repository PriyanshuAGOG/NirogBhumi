<?php
/**
 * Questions and answers, kept in one place. The FAQs page shows all of them.
 * The WoW and Consultation pages each show five, chosen in nirog_faq_top().
 */

if (!defined('ABSPATH')) {
  exit;
}

function nirog_faq_list() {
  $p = nirog_wow_prices();
  $start = nirog_wow_timestamp(nirog_wow_setting('start_date'));
  $begins = $start && $start > time() ? 'We begin on ' . nirog_wow_date($start) . '.' : ($start ? 'Lessons have begun, and you can still join.' : 'We will announce the start date soon.');
  if ($p['founding']) {
    $begins .= ' The first ' . (int) $p['total_places'] . ' people join at the founding price of ' . nirog_wow_rupees($p['base']) . '.';
  }
  $list = [
    'wow' => [
      'title' => 'WoW',
      'questions' => [
        'what' => ['What is WoW?', ['WoW is an eight-week online programme that helps you make the food choices that are right for you, without the restrictions of a diet. It does this very gently, through meditation, yoga and journalling.']],
        'diet' => ['Is it a diet?', ['No. WoW does not prescribe any diet, nor are there any forbidden foods. Instead, WoW provides you with the tools to help you make intelligent choices.']],
        'time' => ['How much time does it take?', ['About an hour each morning. Plus you get one short video to watch every evening.']],
        'yoga' => ['I have never done yoga. Can I join?', ['Yes. The practice begins gently. Start small, stay consistent, easy does it.']],
        'failed' => ['I have failed at every diet. Why would this work?', ['WoW does not ask for more willpower. Meditation helps you observe your hunger and cravings, and that awareness helps you choose well. If it is still not for you, cancel within 7 days of the beginning of the programme for a full refund.']],
        'anything' => ['Can I really eat anything?', ['No food is forbidden. Meditation increases awareness, which in turn gives you the skill to eat right.']],
        'weight' => ['Will I lose weight?', ['Some people may, but it is not the aim and we do not promise it. We believe that as your awareness grows, you gain more control over how you eat, and over time this may help your weight. Results differ from person to person.']],
        'ailment' => ['Can I join if I have diabetes or any other ailment?', ['Yes, you can join with diabetes or any other health condition. The only exception is pregnancy, so please do not join if you are pregnant. Some yoga poses are not safe with certain conditions, and we will tell you which ones to leave out. Please speak to your doctor before you change your diet or any medicine.']],
        'not-for' => ['Who is WoW not for?', ['WoW is not a treatment for any disease or health condition. So keep your doctor informed before changing your diet. Never change your medicine on your own. If you are pregnant, please do not join.']],
        'weeks-1-4' => ['What happens in weeks 1 to 4?', ['Every morning, a recorded lesson guides you through the practice, step by step. Every evening, a short video helps what you learnt settle in and strengthens your resolve.']],
        'weeks-5-8' => ['What happens in weeks 5 to 8?', ['You practise what you learnt in the first four weeks, so that it becomes a part of who you are. Every evening, a short video strengthens your resolve. And a weekly check-in makes sure you feel supported.']],
        'begin' => ['When does it begin?', [$begins]],
        'guarantee' => ['How does the 7-day money-back guarantee work?', ['Your seven days begin on the first day of the programme, or on the day you join if lessons have already begun. If you wish to cancel in that time, press one button on your own WoW page and we return your full fee.']],
        'circle' => ['What is a WoW Circle?', ['Three or five people who join together comprise a WoW Circle. Making a change all by oneself can be overwhelming. As a part of a Circle, that task becomes much easier. Each person gets ' . (int) nirog_wow_setting('circle3') . '% off in a Circle of three and ' . (int) nirog_wow_setting('circle5') . '% off in a Circle of five. You can pay for everyone, or each person can pay their own share.']],
      ],
    ],
    'remission' => [
      'title' => 'Diabetes Reversal & Remission',
      'questions' => [
        'remission-1' => ['Can Type 2 diabetes really go into remission?', ['For many people, yes. Research shows that Type 2 diabetes can go into remission when the body’s metabolic environment improves deeply enough, especially through weight reduction where needed, improved insulin sensitivity, reduced organ fat, better food habits, movement, sleep and stress regulation.', 'Remission is not guaranteed for everyone, but it is a real and measurable possibility.']],
        'remission-2' => ['What does diabetes remission mean?', ['The American Diabetes Association-led international consensus defines remission as HbA1c below 6.5%, measured at least three months after stopping glucose-lowering medication.', 'This does not mean a permanent cure. It means that blood sugar is no longer in the diabetic range at that point in time without diabetes medication.']],
        'remission-3' => ['Is remission the same as cure?', ['No. Diabetes can return if the underlying causes return, including excess weight, poor food habits, lack of movement, poor sleep, high stress and processed food dependence. Remission must be protected through continued lifestyle discipline, regular monitoring and medical supervision.']],
        'promise' => ['Do you promise diabetes reversal?', ['No. We do not promise a cure or guaranteed reversal. We work seriously toward improving the root causes of Type 2 diabetes. Some people may achieve remission, some may reduce medication dependence, and others may improve blood sugar, weight, energy, digestion, sleep and overall metabolic health. Results vary from person to person.']],
        'remission-5' => ['Is diabetes reversal possible if diabetes is hereditary?', ['Family history increases risk, but it does not make diabetes inevitable or irreversible. Lifestyle, food, sleep, stress, movement and weight can strongly influence metabolic health even when diabetes runs in the family.']],
      ],
    ],
    'safety' => [
      'title' => 'Safety, Medicine & Medical Supervision',
      'questions' => [
        'safety-1' => ['Can I stop my diabetes medicines after joining?', ['No. Please do not stop or change diabetes medicines or insulin suddenly. If your blood sugar improves, medication changes must be discussed with and prescribed by your treating doctor.']],
        'safety-2' => ['Is Nirog Bhumi a replacement for my doctor?', ['No. Nirog Bhumi does not replace your doctor, diabetologist, diagnosis, emergency care or medical treatment. We provide education, lifestyle guidance, structured programs, habit support and natural health practices.']],
        'insulin' => ['What if I am already on insulin?', ['You may still begin with a consultation, but insulin users need extra caution and close medical supervision. Any medication or insulin adjustment must be handled by your treating doctor.']],
        'safety-4' => ['Is the program safe for everyone?', ['Not every practice is suitable for every person. People with heart disease, uncontrolled blood pressure, advanced complications, kidney disease, recent surgery, pregnancy, severe weakness or other medical concerns may need modifications and medical clearance.']],
      ],
    ],
    'consultation' => [
      'title' => 'Consultation & Programs',
      'questions' => [
        'session' => ['What happens in the 30-minute consultation?', ['The consultation helps us understand your diabetes history, lifestyle rhythm, food habits, sleep, stress, medication context and current challenges. You will also receive simple, practical actions that you can begin immediately.']],
        'ready' => ['What should I keep ready before the consultation?', ['Please keep recent HbA1c, fasting sugar, post-meal sugar readings, current medicines, weight history, food routine, sleep pattern, activity level, stress levels and any relevant medical reports ready.', 'You will see a short form on our website right after you pay for the consultation, which will ask for all the information required.']],
        'reschedule' => ['Can I cancel or reschedule the consultation?', ['Yes, you can cancel or reschedule at least 24 hours before your session.']],
        'consultation-3' => ['Which Nirog Bhumi program should I start with?', ['If you are unsure, start with a consultation. Based on your current condition, goals, readiness and lifestyle patterns, the team can guide you toward the most suitable next step.']],
        'six-month' => ['What is the 6-Month Diabetes Reversal Program?', ['It is an integrated lifestyle program combining food regulation, yoga, naturopathy, Ayurveda, acupressure, meditation, sleep correction, habit tracking and community support. It is designed to work on the underlying conditions that contribute to Type 2 diabetes.']],
        'yoga-diabetes' => ['What is Yoga for Diabetes?', ['Yoga for Diabetes is a structured yoga program using asanas, pranayama, meditation and relaxation practices to support diabetes reversal through movement, breath, stress reduction and core strength.']],
      ],
    ],
    'lifestyle' => [
      'title' => 'Lifestyle, Food & Yoga',
      'questions' => [
        'lifestyle-1' => ['Is the program only about diet?', ['No. We work on food, movement, yoga, sleep, stress, digestion, habits, connection with nature, habit tracking and community support. The whole metabolic environment must improve.']],
        'lifestyle-2' => ['What kind of diet does Nirog Bhumi recommend?', ['Nirog Bhumi recommends fibre-rich, plant-based whole foods eaten as close to their natural form as possible, while reducing ultra-processed foods, refined carbohydrates, added sugars, fried foods and processed substitutes.']],
        'lifestyle-3' => ['Why do you focus on movement and yoga?', ['Muscles are one of the body’s biggest glucose sinks. Movement helps move glucose out of the blood and into cells. Yoga also supports stress reduction, flexibility, core strength, breath control, sleep discipline and nervous-system balance.']],
        'lifestyle-4' => ['Why do you focus on sleep and stress?', ['Poor sleep and chronic stress can disturb hormones, increase cravings, worsen insulin resistance and make blood sugar harder to control. Yoga Nidra, pranayama, Shavasana, meditation, early light dinners and steady routines support recovery.']],
      ],
    ],
    'results' => [
      'title' => 'Results, Tracking & Commitment',
      'questions' => [
        'results-1' => ['How soon can I see results?', ['Some people may notice early changes in energy, digestion, sleep, cravings or glucose readings within days or weeks. Deeper metabolic change takes time. The goal is sustainable improvement, not a temporary drop in sugar.']],
        'progress' => ['How will progress be tracked?', ['Progress may be tracked through blood sugar readings, HbA1c, weight, waist, habits, food discipline, sleep, movement, stress, digestion and energy. The 6-month program also tracks habit adherence.']],
        'results-3' => ['What if I cannot follow everything perfectly?', ['You do not need to be perfect. You need to be consistent. The program focuses on small daily changes repeated long enough to become part of your life.']],
        'results-4' => ['Will I be judged if I fail?', ['No. Nirog Bhumi is built around support, not shame. Community groups are designed to create encouragement, accountability and shared progress.']],
      ],
    ],
    'unsure' => [
      'title' => 'Still unsure?',
      'questions' => [
        'unsure-1' => ['I am interested but confused. What should I do first?', ['Start with a 30-minute consultation. We will help you understand your current health picture, what may be affecting your diabetes and which first steps are most suitable.']],
        'unsure-2' => ['Is this emergency care?', ['No. If you have very high or very low blood sugar, chest pain, breathlessness, fainting, severe weakness, confusion, infection or urgent symptoms, contact your doctor or emergency medical services immediately.']],
      ],
    ],
  ];
  // The six-month and yoga programmes are put away for now, so their questions
  // wait too. Showing programmes again in WoW > Settings brings them back.
  if (nirog_site_hides('programmes')) {
    unset($list['consultation']['questions']['six-month'], $list['consultation']['questions']['yoga-diabetes']);
    $list['results']['questions']['progress'][1] = [str_replace(' The 6-month program also tracks habit adherence.', '', $list['results']['questions']['progress'][1][0])];
  }
  return $list;
}

/** The five questions shown on a page before "Read all FAQs". */
function nirog_faq_top($page) {
  $top = [
    'wow' => [['wow', 'time'], ['wow', 'yoga'], ['wow', 'failed'], ['wow', 'ailment'], ['wow', 'guarantee']],
    'consultation' => [['consultation', 'session'], ['consultation', 'ready'], ['remission', 'promise'], ['safety', 'insulin'], ['consultation', 'reschedule']],
  ];
  $list = nirog_faq_list();
  $questions = [];
  foreach ($top[$page] ?? [] as [$group, $key]) {
    $questions[] = $list[$group]['questions'][$key];
  }
  return $questions;
}

function nirog_faqs_html($questions, $first_open = false) {
  foreach ($questions as [$question, $answers]) {
    echo '<details class="nw-faq"' . ($first_open ? ' open' : '') . '><summary class="nw-faq__q">' . esc_html($question) . '</summary>';
    foreach ($answers as $answer) {
      echo '<p class="nw-faq__a">' . esc_html($answer) . '</p>';
    }
    echo '</details>';
    $first_open = false;
  }
}

function nirog_faqs_all_link() {
  echo '<p class="nw-faq-all"><a class="nw-btn nw-btn--ghost" href="' . esc_url(home_url('/faqs/')) . '">Read all FAQs</a></p>';
}
