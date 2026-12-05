// 🧪 Create a separate MariaDB instance under ignored test storage; never start the normal XAMPP service.
const {spawn,spawnSync}=require('node:child_process');
const fs=require('node:fs');const path=require('node:path');const net=require('node:net');
const root=path.resolve(__dirname,'..');const bin='C:/xampp/mysql/bin';
const delay=ms=>new Promise(r=>setTimeout(r,ms));
async function freePort(){const server=net.createServer();await new Promise(r=>server.listen(0,'127.0.0.1',r));const p=server.address().port;await new Promise(r=>server.close(r));return p;}
(async()=>{
    const port=await freePort();const directory=path.join(root,'storage/testing/mysql-'+Date.now());
    if(fs.existsSync(directory))throw new Error('Refusing to replace test storage');
    const init=spawnSync(bin+'/mysql_install_db.exe',['--datadir='+directory,'--port='+port,'--silent'],{windowsHide:true,encoding:'utf8'});
    if(init.status!==0)throw new Error(init.stdout+init.stderr);
    const server=spawn(bin+'/mysqld.exe',['--defaults-file='+path.join(directory,'my.ini'),'--basedir=C:/xampp/mysql','--datadir='+directory,'--bind-address=127.0.0.1','--port='+port,'--console'],{windowsHide:true,stdio:'ignore'});
    try {
        let ready=false;
        for(let i=0;i<100;i++){const result=spawnSync(bin+'/mysqladmin.exe',['--host=127.0.0.1','--port='+port,'--user=root','--connect-timeout=1','ping'],{windowsHide:true,stdio:'ignore'});if(result.status===0){ready=true;break;}await delay(100);}
        if(!ready)throw new Error('Temporary MySQL server did not start');
        const test=spawn('php',['tools/mysql-regression.php',String(port)],{cwd:root,windowsHide:true,stdio:'inherit'});
        const status=await new Promise(resolve=>test.on('exit',resolve));if(status!==0)throw new Error('MySQL regression failed with exit '+status);
    } finally {
        spawnSync(bin+'/mysqladmin.exe',['--host=127.0.0.1','--port='+port,'--user=root','shutdown'],{windowsHide:true,stdio:'ignore'});
        server.kill();
    }
})().catch(error=>{console.error(error.stack);process.exitCode=1;});
