function checkDiscount() {
  const now = new Date();
  const minute = now.getMinutes();
  const isOdd = minute % 2 === 1;

  const msg = isOdd
    ? "🎉 Discount available right now! (Odd minute)"
    : "⏳ No discount at the moment. Try again next minute! (Even minute)";

  alert(msg);
  
}