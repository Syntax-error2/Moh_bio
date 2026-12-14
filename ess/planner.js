(() => {
    const output=document.querySelector('#estimate');
    if(!output)return;
    const form=output.closest('form');
    const update=()=>{
        const type=form.elements.category.value;
        const credit=type.startsWith('Vacation Leave')?'vl':type.startsWith('Sick Leave')?'sl':null;
        const days=Number(form.elements.days.value);
        if(!credit || output.dataset[credit]===''){
            output.textContent='HR will confirm the credit for this leave type.';
            return;
        }
        const balance=Number(output.dataset[credit]);
        const after=Number((balance-days).toFixed(3));
        output.textContent=days>0?(after<0?'Exceeds posted credits by '+(-after)+' days. Check with HR.':'Estimated balance after leave · '+after+' days'):'Enter working days to estimate your remaining credits.';
    };
    form.addEventListener('input',update);
    update();
})();
