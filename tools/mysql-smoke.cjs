// 🧪 Create a separate, genuine MySQL 8 instance under ignored test storage. It never touches the normal MySQL80 service (port 3306),
// its databases, or XAMPP's MariaDB. Set MYSQL_HOME to use a different MySQL 8 installation; set KEEP_TEST_DATA=1 to keep the data folder after a pass.
const {spawn,spawnSync}=require('node:child_process');
const fs=require('node:fs');const path=require('node:path');const net=require('node:net');
const root=path.resolve(__dirname,'..');
const base=(process.env.MYSQL_HOME||'C:/Program Files/MySQL/MySQL Server 8.0').replace(/\\/g,'/');const bin=base+'/bin';
const delay=ms=>new Promise(r=>setTimeout(r,ms));
async function freePort(){const server=net.createServer();await new Promise(r=>server.listen(0,'127.0.0.1',r));const p=server.address().port;await new Promise(r=>server.close(r));return p;}
(async()=>{
    // Only genuine MySQL 8 server tools are accepted (not MariaDB, not another major version).
    const found=spawnSync(bin+'/mysqld.exe',['--version'],{windowsHide:true,encoding:'utf8'});
    if(found.error||found.status!==0||!/Ver 8\./.test(found.stdout)||/MariaDB/i.test(found.stdout))throw new Error('MySQL 8 server tools not found in '+bin+' (found: '+(found.stdout||found.error)+')');
    const port=await freePort();const directory=path.join(root,'storage/testing/mysql-'+Date.now());
    if(port===3306)throw new Error('Refusing port 3306: it belongs to the normal MySQL service');
    if(fs.existsSync(directory))throw new Error('Refusing to replace test storage');
    // --no-defaults: no option file (for example the service's my.ini) is read. --initialize-insecure creates the data folder with a passwordless root (local test instance only).
    const init=spawnSync(bin+'/mysqld.exe',['--no-defaults','--initialize-insecure','--basedir='+base,'--datadir='+directory,'--console'],{windowsHide:true,encoding:'utf8'});
    if(init.status!==0)throw new Error('Could not initialize the temporary MySQL data folder:\n'+init.stdout+init.stderr);
    const errorLog=path.join(directory,'mysqld.err');
    const server=spawn(bin+'/mysqld.exe',['--no-defaults','--basedir='+base,'--datadir='+directory,'--bind-address=127.0.0.1','--port='+port,'--mysqlx=OFF','--skip-log-bin','--log-error='+errorLog],{windowsHide:true,stdio:'ignore'});
    const stopped=new Promise(resolve=>server.on('exit',resolve));
    let passed=false;
    try {
        let ready=false;
        for(let i=0;i<600;i++){const result=spawnSync(bin+'/mysqladmin.exe',['--no-defaults','--host=127.0.0.1','--port='+port,'--user=root','--connect-timeout=1','ping'],{windowsHide:true,stdio:'ignore'});if(result.status===0){ready=true;break;}await delay(100);}
        if(!ready)throw new Error('Temporary MySQL server did not start (see '+errorLog+')');
        const test=spawn('php',['tools/mysql-regression.php',String(port)],{cwd:root,windowsHide:true,stdio:'inherit'});
        const status=await new Promise(resolve=>test.on('exit',resolve));if(status!==0)throw new Error('MySQL regression failed with exit '+status);
        passed=true;
    } finally {
        spawnSync(bin+'/mysqladmin.exe',['--no-defaults','--host=127.0.0.1','--port='+port,'--user=root','shutdown'],{windowsHide:true,stdio:'ignore'});
        await Promise.race([stopped,delay(30000)]);server.kill();
        // After a pass the temporary data folder (about 200 MB) is removed; after a failure it is kept for diagnosis. Only this run's own folder is ever removed.
        if(passed&&!process.env.KEEP_TEST_DATA&&path.basename(directory).startsWith('mysql-')&&path.dirname(directory)===path.join(root,'storage/testing')){
            try{fs.rmSync(directory,{recursive:true,force:true,maxRetries:10,retryDelay:300});}catch(error){console.error('Could not remove '+directory+': '+error.message);}
        }
    }
})().catch(error=>{console.error(error.stack);process.exitCode=1;});
