import{d as s}from"./index-BI6PeDGi.js";const r={getAll:()=>s.get("/sales"),create:e=>s.post("/sales",e),returnSale:e=>s.post(`/sales/${e}/return`),remove:e=>s.del(`/sales/${e}`)};export{r as S};
